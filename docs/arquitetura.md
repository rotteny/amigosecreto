# Arquitetura

Laravel 13, Inertia 3, Vue 3 (TypeScript), Tailwind 4 e SQLite. Sem contas: todo acesso é por link secreto. Interface em pt-BR, código em inglês.

## Modelo de segredo

| Segredo | Onde vive | No banco |
|---|---|---|
| Token do organizador (32 bytes, base64url) | URL do organizador | só `sha256` |
| Token do participante (32 bytes, base64url) | URL do participante | só `sha256` |
| PIN (6 dígitos) | cabeça do participante | nada, nem hash |
| Senha do grupo | combinada entre as pessoas | hash do Laravel |

### Modo cofre
1. Ao entrar, o servidor gera um par de chaves `crypto_box` para o participante. A pública fica em claro. A privada é cifrada (`crypto_secretbox`) com uma chave derivada por Argon2id de `token || PIN`, com salt próprio. O custo do Argon2id fica gravado na linha, para que mudar a configuração não inutilize cofres antigos.
2. No sorteio, o servidor sela (`crypto_box_seal`) para a chave pública de cada pessoa um payload de **tamanho fixo** com versão do sorteio e id de quem ela tirou. Só isso é gravado, em `sealed_match`.
3. Na revelação, token + PIN abrem a chave privada, que abre o envelope. PIN errado é detectado pela autenticação do `secretbox`.

Consequências:
- Uma cópia do banco, mesmo com a `APP_KEY`, não revela pares: falta o token, que tem 256 bits. Por isso o PIN curto não é o elo fraco; contra tentativa online existe rate limit.
- O organizador não vê pares em nenhuma tela.
- PIN esquecido não tem recuperação. Antes do sorteio a pessoa pode ser removida e entrar de novo; depois, só refazendo o sorteio sem ela.
- **Limite honesto:** quem controla o servidor em execução pode alterar o código ou capturar token e PIN em uso. O cofre protege o banco e os backups, não contra um servidor malicioso.
- **Limites da matemática:** com 3 participantes só existem dois resultados, então quem abre o próprio cofre deduz os outros pares. E quem organiza pode criar tantas exclusões que sobre uma única solução (ex.: 4 pessoas em que só A-B e C-D são permitidos).

### O que NÃO pode vazar o par por outro caminho
- `messages` e `gift_status` pertencem a quem **recebe**; nunca gravar id de quem presenteia. A autoria é só o lado: `giver` ou `receiver`.
- O DevTools do Inertia fica desligado: ele grava em disco as props das páginas, inclusive as do cofre aberto.
- Nenhum log, evento, exceção ou timestamp pode ligar as duas pontas. O participante que abre o cofre não tem nada atualizado na própria linha, e `participants` não tem `updated_at`: o horário do status do presente, cruzado com logs de acesso, apontaria quem presenteia.
- Sessão em arquivo, **nunca no banco** (`SESSION_DRIVER=file`): ela guarda o cofre aberto e a última URL, que contém o token. No banco, uma cópia dele com a `APP_KEY` revelaria pares. O cache também fica em arquivo.
- PIN, senha, endereço e mensagens não voltam para a sessão em erro de validação (`dontFlash`).
- O cofre aberto fica em sessão cifrada (`SESSION_ENCRYPT=true`), expira em 30 min e guarda o id de quem foi tirado amarrado ao participante e à versão do sorteio.
- Páginas com token: `Referrer-Policy: no-referrer`, `X-Robots-Tag: noindex`, `Cache-Control: no-store`.

## Sorteio
- Embaralhamento com `Random\Randomizer`, cujo gerador padrão é criptográfico. Primeiro, amostragem por rejeição (permutação uniforme aceita se respeitar todas as regras), com número limitado de tentativas.
- Esgotadas as tentativas, emparelhamento bipartido aleatorizado (caminhos aumentantes): sempre termina e encontra solução se houver. Aqui a escolha é aleatória, mas não exatamente uniforme.
- Sem emparelhamento perfeito, o sorteio é impossível: o erro traz os nomes do conjunto que trava (violação de Hall) para o organizador ajustar as exclusões.
- Transação com trava: no SQLite, `BEGIN IMMEDIATE` põe as escritas em fila (ele ignora `FOR UPDATE`); em outros bancos, trava da linha do grupo. Sortear tranca o grupo. Refazer incrementa `draw_version`, troca todos os envelopes e apaga mensagens e status de presente.
- Viabilidade é checada também ao editar exclusões, antes do sorteio. Exclusão que trava é aceita com aviso, porque mais gente ainda pode entrar. Com menos de 3 pessoas, `feasible` é falso e `blocked_names` vem vazio.

## Dados
- **groups**: `code` (6 caracteres sem ambíguos, único), `admin_token_hash`, `name`, `rules`, `gift_value_cents?`, `location?` (local da troca), `join_deadline?`, `event_date`, `password_hash?`, `locked_at?`, `draw_version` (só cresce; 0 = nunca sorteado), `drawn_at?` (null = não sorteado)
- **participants**: UUID v4, `group_id`, `name`, `name_key` (nome normalizado, único no grupo; o SQLite só ignora maiúsculas sem acento), `token_hash`, `public_key`, `encrypted_secret_key`, `kdf_salt`, `kdf_opslimit`, `kdf_memlimit`, `sealed_match?`, `address?` e `delivery_notes?` (cast `encrypted`), `gift_status` (`none|bought|shipped|received`) e `tracking_code?` (cifrado): o presente que a pessoa vai **receber**
- **exclusions**: `group_id`, `participant_a_id`, `participant_b_id` (par simétrico, único, ids ordenados)
- **wishes**: `participant_id`, `title`, `description?`, `links` (JSON, até 5, só http/https)
- **messages**: `receiver_id`, `side` (`giver|receiver`), `body` (cifrado), `created_at`

Expurgo: comando agendado apaga grupo e tudo ligado a ele 30 dias após `event_date`. `secure_delete` do SQLite sobrescreve o conteúdo apagado.

## Regras
- Mínimo de 3 participantes para sortear.
- Entrar exige: código válido, grupo destrancado, não sorteado, dentro do prazo e senha certa, se houver.
- Remover participante e editar exclusões, só antes do sorteio. Depois, o caminho é "Desfazer sorteio" (volta a `drawn_at = null`, apaga envelopes, mensagens e status; `draw_version` **não** volta, senão um cofre aberto antes valeria no sorteio seguinte; o grupo segue trancado até o organizador destrancar), mudar e sortear de novo.
- O organizador vê nomes, tamanho da lista de desejos (contagem) e se há endereço (sim/não). Não vê endereço, desejos nem mensagens.
- Desejos, endereço e detalhes só aparecem para a própria pessoa e para quem a tirou, com o cofre aberto.
- Rate limit por minuto: entrada 30 por IP e 30 por código; consulta de código 60 por IP; criação 5 por IP; mensagens 20 por IP; demais ações dos links 120 por IP.
- PIN: 5 erros a cada 15 min por participante, contados sob trava (tentativas simultâneas entram em fila). Acertar o PIN não zera a conta. O bloqueio volta como erro do campo `pin`.
- Confirmar o recebimento vale em qualquer status (presente entregue em mãos); depois disso, quem presenteia não altera mais o status.

## HTTP e páginas Inertia
Erros de ação via flash `toast: {type: 'success'|'error', message}` (`page.flash.toast`); validação pelos `errors` do Inertia. Erros 403, 404, 419, 429 e 500 (fora do debug) renderizam a página `Error` com a prop `status`. Datas em ISO `YYYY-MM-DD`.

| Rota | Página / ação |
|---|---|
| `GET /` | `Home`: apresentação e formulário de criar grupo (mesmo `POST /grupos`) |
| `GET /meus-grupos` | `MyGroups`: links guardados só no navegador (`localStorage`); o servidor não recebe a lista |
| `POST /grupos` | `name, rules?, gift_value_cents?, location?, join_deadline?, event_date, password?` → redireciona para o link do organizador |
| `GET /entrar/{code?}` · `POST /entrar` | `groups/Join` (`code, name, password?, pin, pin_confirmation`) → redireciona para o link do participante |
| `GET /o/{adminToken}` | `organizer/Show` |
| `PATCH /o/{adminToken}` | editar `name, rules, gift_value_cents, location, join_deadline, event_date` |
| `PUT /o/{adminToken}/senha` | `password` (null remove) |
| `PUT /o/{adminToken}/trava` | `locked: bool` |
| `DELETE /o/{adminToken}/participantes/{participant}` | remover |
| `POST /o/{adminToken}/exclusoes` · `DELETE /o/{adminToken}/exclusoes/{exclusion}` | `participant_a_id, participant_b_id` |
| `POST /o/{adminToken}/sorteio` · `DELETE /o/{adminToken}/sorteio` | sortear · desfazer |
| `GET /p/{token}` | `participant/Show` |
| `POST /p/{token}/desejos` · `PATCH` e `DELETE /p/{token}/desejos/{wish}` | `title, description, links[]` |
| `PUT /p/{token}/entrega` | `address, delivery_notes` |
| `POST /p/{token}/cofre` · `DELETE /p/{token}/cofre` | `pin`: abrir · fechar |
| `POST /p/{token}/mensagens` | `side, body` (`giver` exige cofre aberto) |
| `PUT /p/{token}/presente` | `status: bought|shipped, tracking_code?` (exige cofre aberto) |
| `PUT /p/{token}/recebido` | quem recebe confirma |

Tamanhos máximos: grupo `name` 80, `rules` 2000, `location` 150, valor R$ 100.000, senha 4 a 72, `event_date` em até 2 anos; pessoa `name` 60, PIN 6 dígitos, `address` 500, `delivery_notes` 1000; desejo `title` 120, `description` 1000, 5 links de 2048; mensagem 1000; `tracking_code` 50.

Depois de cada ação o redirecionamento é para a página do próprio link, sem usar `Referer` nem a URL anterior da sessão. Todas as respostas levam CSP sem script inline, `no-store` e `no-referrer`; só a Home pode ser indexada. As páginas com token cifram o histórico do navegador, e fechar o cofre o limpa.

### Props
```ts
type GroupSummary = { code: string; name: string; rules: string | null; gift_value_cents: number | null; location: string | null;
  join_deadline: string | null; event_date: string; has_password: boolean; locked: boolean;
  drawn: boolean; draw_version: number; participants_count: number }
type Wish = { id: number; title: string; description: string | null; links: string[] }
type Message = { id: number; side: 'giver' | 'receiver'; body: string; created_at: string }
type Gift = { status: 'none' | 'bought' | 'shipped' | 'received'; tracking_code: string | null }

// groups/Join
{ code: string | null; group: { name: string; has_password: boolean; joinable: boolean; reason: string | null } | null }
// organizer/Show
{ group: GroupSummary; admin_url: string; join_url: string; min_participants: number;
  participants: { id: string; name: string; wishes_count: number; has_address: boolean }[];
  exclusions: { id: number; a: { id: string; name: string }; b: { id: string; name: string } }[];
  feasibility: { feasible: boolean; blocked_names: string[] } }
// participant/Show
{ group: GroupSummary; personal_url: string; just_joined: boolean;
  me: { name: string; wishes: Wish[]; address: string | null; delivery_notes: string | null };
  participants: string[];
  receiving: { gift: Gift; messages: Message[] } | null;      // após o sorteio: conversa com quem me tirou
  vault: { open: boolean; match: { name: string; wishes: Wish[]; address: string | null;
    delivery_notes: string | null; gift: Gift; messages: Message[] } | null } }
```

## Decisões de interface
- O organizador **não** digita os participantes: cada pessoa entra com o código e cria o próprio PIN. Se o organizador cadastrasse alguém, teria o link dela. No lugar do campo "Adicionar" do layout fica o convite (código, copiar, WhatsApp).
- A revelação segue o layout: PIN, envelope, contagem 3-2-1 e nome. Com `prefers-reduced-motion`, ou ao rever, vai direto ao nome.
- Fontes (Fraunces e Inter) servidas pelo próprio site, sem chamadas a terceiros nas páginas com token.

## LGPD
Princípio: pedir o mínimo, mostrar só a quem precisa, guardar pouco tempo e deixar a pessoa apagar sozinha.

| Dado | Para quê | Quem vê | Proteção |
|---|---|---|---|
| Nome ou apelido | identificar no grupo | o grupo | cifrado; unicidade por HMAC (`name_key`), nunca em claro |
| Desejos | escolher o presente | a pessoa e quem a tirou | cifrados |
| Endereço e detalhes (opcionais) | enviar o presente | a pessoa e quem a tirou | cifrados |
| Mensagens e rastreio | combinar a entrega | os dois lados | cifrados |
| IP | limitar abuso | ninguém | só no rate limit, em hash com chave, pelo tempo da janela |

- **Não coletamos** e-mail, telefone, CPF nem data de nascimento. Sem analytics, sem terceiros, só cookies necessários (sessão e CSRF).
- **Informação:** `GET /privacidade` (página `Privacy`, prop `contact: string | null`, de `PRIVACY_CONTACT` no `.env`), com link no rodapé, ao entrar e junto do endereço. A tela de entrar informa o que é coletado, por quanto tempo, e pede apelido a quem preferir não usar o nome. Menor de idade participa com o responsável.
- **Acesso e portabilidade:** `GET /p/{token}/meus-dados` baixa um JSON com nome, desejos, entrega e as mensagens da conversa com quem a tirou, só o texto e o lado, sem id nem data. As mensagens que a pessoa enviou a quem ela tirou ficam de fora, porque poderiam revelar o par; o arquivo e a tela dizem isso, e elas continuam visíveis com o cofre aberto.
- **Correção:** nome (antes do sorteio) por `PUT /p/{token}/nome`; desejos e entrega a qualquer momento.
- **Eliminação:** `DELETE /p/{token}`, com `name` digitado para confirmar (sem PIN: quem o esqueceu não pode perder o direito). Antes do sorteio, sai do grupo e tudo é apagado. Depois, apaga desejos, endereço, detalhes, rastreio e a conversa com quem a tirou, e marca `left` (booleano, sem horário). O nome e as mensagens que ela enviou a quem tirou ficam até o expurgo: apagá-las mostraria quem era o par. Se o sorteio for desfeito, quem tem `left` é removido de vez. O link continua abrindo, para ver quem tirou.
- **Encerramento:** `DELETE /o/{adminToken}`, com `name` do grupo digitado para confirmar, apaga o grupo inteiro na hora. As duas exclusões rodam em `GroupTransaction`.
- **Retenção:** endereço, detalhes e rastreio são apagados 10 dias após a troca; o resto, 30 dias após. Teto absoluto: 13 meses desde a criação, mesmo que a data mude. `PRAGMA secure_delete = ON` e `wal_checkpoint(TRUNCATE)` após exclusões e expurgo. Entradas vencidas do cache de limites são limpas por tarefa agendada, sem zerar contadores ativos.
- **Deploy:** backups de no máximo 7 dias, com expurgo reaplicado ao restaurar; log de acesso desligado em `/p/` e `/o/` (mascarar só o token não basta: IP e hora também ligam as pontas); `PRIVACY_CONTACT` obrigatório em produção.

Nenhuma medida técnica garante conformidade sozinha: quem publica o sistema é o controlador e precisa informar um contato real.

## Endurecimento após a revisão de segurança
- `messages.created_at` guarda só a data (a ordem vem do id): horário exato + log de acesso permitiria ligar as duas pontas. O chat mostra o dia.
- **Par forçado:** o sorteio é recusado se alguma pessoa só tiver um destino possível. `feasibility` ganha `forced_names: string[]`, e `feasible` só é verdadeiro sem travados nem forçados.
- **Transparência:** `participant/Show` ganha `exclusions: { a: string; b: string }[]`. Com `group.draw_version`, cada pessoa vê as restrições e quantas vezes o sorteio foi feito.
- Cofre: abrir e fechar destroem a sessão anterior; sessões vencidas são apagadas por tarefa agendada.
- Limites: até 100 pessoas por grupo, 30 desejos por pessoa, 20 aberturas de cofre por participante a cada 15 min; IPv6 contado por /64; senha de grupo com 8 caracteres ou mais, com contagem de erros por código em janela longa sem barrar quem acerta; PIN recusa sequências e repetições (`123456`, `000000`).
- Produção: `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, HSTS, proxies confiáveis explícitos, `/p/` e `/o/` fora do log de acesso, sessões fora dos backups.
- Inevitável sem identidade: o organizador pode remover alguém e entrar com o mesmo nome, ou refazer o sorteio. A transparência acima ajuda o grupo a perceber.
- Depois do sorteio, `wishes_count` e `has_address` vão como `null` para o organizador: mudanças ali poderiam apontar quem agiu.
- `participants.created_at` guarda só a data, e o id é aleatório (UUID v4), sem horário embutido como no ULID.
- `name_key` inclui o `group_id` no HMAC; listas ordenam pelo nome decifrado. Nome, regras e local do grupo também são cifrados.
