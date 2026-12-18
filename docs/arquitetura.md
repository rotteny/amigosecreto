# Arquitetura

Laravel 13, Inertia 3, Vue 3 (TypeScript), Tailwind 4 e SQLite. Sem contas: todo acesso é por link secreto. Interface em pt-BR, código em inglês.

## Modelo de segredo

| Segredo | Onde vive | No banco |
|---|---|---|
| Token do organizador (32 bytes, base64url) | URL do organizador | só `sha256` |
| Token do participante (32 bytes, base64url) | URL do participante | só `sha256` |
| Senha do grupo | combinada entre as pessoas | hash do Laravel |

### Envelope selado
1. Ao entrar, o servidor gera um par de chaves `crypto_box` para o participante. A pública fica em claro. A privada é cifrada (`crypto_secretbox`) com uma chave derivada do token do link. O token tem 256 bits, então não é preciso KDF lento.
2. No sorteio, o servidor sela (`crypto_box_seal`) para a chave pública de cada pessoa um payload de **tamanho fixo** com versão do sorteio e id de quem ela tirou. Só isso é gravado, em `sealed_match`.
3. Na revelação, o token da URL abre a chave privada, que abre o envelope. Nada do par vai para sessão, cache ou log.

Consequências:
- Uma cópia do banco, mesmo com a `APP_KEY`, não revela pares: falta o token, que só existe no link de cada pessoa.
- O organizador não vê pares em nenhuma tela.
- Quem tem o link vê o resultado: ele é pessoal e não tem recuperação. Link perdido antes do sorteio: a pessoa é removida e entra de novo; depois, é preciso desfazer o sorteio.
- **Limite honesto:** quem controla o servidor em execução pode alterar o código ou capturar tokens em uso. O envelope protege o banco e os backups.
- **Limite da matemática:** com 3 participantes só existem dois resultados, então quem vê o próprio deduz os outros pares.

### O que NÃO pode vazar o par por outro caminho
- `messages` e `gift_status` pertencem a quem **recebe**; nunca gravar id de quem presenteia. A autoria é só o lado: `giver` ou `receiver`.
- O DevTools do Inertia fica desligado: ele grava em disco as props das páginas.
- Nenhum log, evento, exceção ou horário pode ligar as duas pontas. Revelar não atualiza nada no banco, e `participants` não tem `updated_at`.
- Sessão e cache em arquivo, **nunca no banco**: a sessão guarda a última URL, que contém o token. `SESSION_ENCRYPT=true`.
- Senha, endereço e mensagens não voltam para a sessão em erro de validação (`dontFlash`).
- Páginas com token: `Referrer-Policy: no-referrer`, `X-Robots-Tag: noindex`, `Cache-Control: no-store`.

## Sorteio
- Embaralhamento com `Random\Randomizer`, cujo gerador padrão é criptográfico. Primeiro, amostragem por rejeição (permutação uniforme aceita se respeitar todas as regras), com número limitado de tentativas.
- Esgotadas as tentativas, emparelhamento bipartido aleatorizado (caminhos aumentantes): sempre termina e encontra solução se houver. Aqui a escolha é aleatória, mas não exatamente uniforme.
- Sem emparelhamento perfeito, o sorteio é impossível: o erro traz os nomes do conjunto que trava (violação de Hall) para o organizador ajustar as exclusões.
- Transação com trava: no SQLite, `BEGIN IMMEDIATE` põe as escritas em fila (ele ignora `FOR UPDATE`); em outros bancos, trava da linha do grupo. Sortear tranca o grupo. Refazer incrementa `draw_version`, troca todos os envelopes e apaga mensagens e status de presente.
- Viabilidade é checada também ao editar exclusões, antes do sorteio. Exclusão que trava é aceita com aviso, porque mais gente ainda pode entrar. Com menos de 3 pessoas, `feasible` é falso e `blocked_names` vem vazio.

## Dados
- **groups**: `code` (6 caracteres sem ambíguos, único), `admin_token_hash`, `name`, `rules`, `gift_value_cents?`, `location?` (local da troca), `join_deadline?`, `event_date`, `password_hash?`, `locked_at?`, `draw_version` (só cresce; 0 = nunca sorteado), `drawn_at?` (null = não sorteado)
- **participants**: UUID v4, `group_id`, `name`, `name_key` (HMAC do nome normalizado, único no grupo), `left`, `token_hash`, `public_key`, `encrypted_secret_key`, `sealed_match?`, `address?` e `delivery_notes?` (cast `encrypted`), `gift_status` (`none|bought|shipped|received`) e `tracking_code?` (cifrado): o presente que a pessoa vai **receber**
- **exclusions**: `group_id`, `participant_a_id`, `participant_b_id` (par simétrico, único, ids ordenados)
- **wishes**: `participant_id`, `title`, `description?`, `links` (JSON, até 5, só http/https)
- **messages**: `receiver_id`, `side` (`giver|receiver`), `body` (cifrado), `position` (ordem na conversa), `created_at` (só a data); id aleatório

Expurgo: comando agendado apaga grupo e tudo ligado a ele 30 dias após `event_date`. `secure_delete` do SQLite sobrescreve o conteúdo apagado.

## Regras
- Mínimo de 3 participantes para sortear.
- Entrar exige: código válido, grupo destrancado, não sorteado, dentro do prazo e senha certa, se houver.
- Remover participante e editar exclusões, só antes do sorteio. Depois, o caminho é "Desfazer sorteio" (volta a `drawn_at = null`, apaga envelopes, mensagens e status; `draw_version` **não** volta, para mostrar quantas vezes houve sorteio; o grupo segue trancado até o organizador destrancar), mudar e sortear de novo.
- O organizador vê nomes, tamanho da lista de desejos (contagem) e se há endereço (sim/não). Não vê endereço, desejos nem mensagens.
- Desejos, endereço e detalhes só aparecem para a própria pessoa e para quem a tirou.
- Rate limit por minuto: entrada 30 por IP; senha de grupo errada, 10 por hora por rede em cada grupo (3 quando o grupo soma 30 erros em 24 h); consulta de código 60 por IP; criação 5 por IP; mensagens 20 por IP; demais acessos aos links 600 por IP (a tela se atualiza a cada 15 s, e a turma pode estar no mesmo wi-fi).
- Confirmar o recebimento vale em qualquer status (presente entregue em mãos); depois disso, quem presenteia não altera mais o status.

## HTTP e páginas Inertia
Erros de ação via flash `toast: {type: 'success'|'error', message}` (`page.flash.toast`); validação pelos `errors` do Inertia. Erros 403, 404, 419, 429 e 500 (fora do debug) renderizam a página `Error` com a prop `status`. Datas em ISO `YYYY-MM-DD`.

| Rota | Página / ação |
|---|---|
| `GET /` | `Home`: apresentação e formulário de criar grupo (mesmo `POST /grupos`) |
| `GET /meus-grupos` | `MyGroups`: links guardados só no navegador (`localStorage`); o servidor não recebe a lista |
| `POST /grupos` | `name, rules?, gift_value_cents?, location?, join_deadline?, event_date, password?` → redireciona para o link do organizador |
| `GET /entrar/{code?}` · `POST /entrar` | `groups/Join` (`code, name, password?`) → redireciona para o link do participante |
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
| `POST /p/{token}/mensagens` | `side, body, draw_version` |
| `PUT /p/{token}/presente` | `status: bought|shipped, tracking_code?, draw_version` (voltar para `bought` apaga o rastreio) |
| `PUT /p/{token}/recebido` | `draw_version`; quem recebe confirma |

Tamanhos máximos: grupo `name` 80, `rules` 2000, `location` 150, valor R$ 100.000, senha 8 a 72, `event_date` até 1 ano após a criação do grupo (cabe no teto de 13 meses); pessoa `name` 60, `address` 500, `delivery_notes` 1000; desejo `title` 120, `description` 1000, 5 links de 2048; mensagem 1000; `tracking_code` 50.

`draw_version` (inteiro, obrigatório) é a versão do sorteio que a tela mostrava (`group.draw_version`). Mensagens, presente e recebido a conferem dentro da transação do grupo: se o sorteio mudou, nada é gravado e volta o toast de erro "O sorteio mudou. Atualize a página.".

Depois de cada ação o redirecionamento é para a página do próprio link, sem usar `Referer` nem a URL anterior da sessão. Todas as respostas levam CSP sem script inline, `no-store` e `no-referrer`; só a Home pode ser indexada (`/privacidade` leva `noindex`). As páginas com token cifram o histórico do navegador.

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
  match?: { name: string; wishes: Wish[]; address: string | null;
    delivery_notes: string | null; gift: Gift; messages: Message[] } | null } // opcional do Inertia: só por partial reload
```

## Decisões de interface
- O organizador **não** digita os participantes: cada pessoa entra com o código. Se o organizador cadastrasse alguém, teria o link dela. No lugar do campo "Adicionar" do layout fica o convite (código, copiar, WhatsApp).
- A revelação segue o layout: envelope, contagem 3-2-1 e nome. O nome só é pedido ao servidor no clique (prop opcional `match`), nunca na carga inicial. Com `prefers-reduced-motion`, ou ao rever, vai direto ao nome.
- Avisos do chat: depois do sorteio a tela refaz sozinha, a cada ~15 s e só com a aba visível, `receiving` (e `match` se já revelou) por um `fetch` parcial silencioso (falha, 429 ou 404 são ignorados), com contador na aba, toast sem nome e título `(n)`; "lida" fica só no `localStorage` (`lib/chatSeen.ts`: hash do token + `draw_version` → id da última mensagem vista) e nunca vai ao servidor.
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
- **Acesso e portabilidade:** `GET /p/{token}/meus-dados` baixa um JSON com nome, desejos, entrega e as mensagens da conversa com quem a tirou, só o texto e o lado, sem id nem data. As mensagens que a pessoa enviou a quem ela tirou ficam de fora, porque poderiam revelar o par; o arquivo e a tela dizem isso, e elas continuam visíveis no chat.
- **Correção:** nome (antes do sorteio) por `PUT /p/{token}/nome`; desejos e entrega a qualquer momento.
- **Eliminação:** `DELETE /p/{token}`, com confirmação na tela. Antes do sorteio, sai do grupo e tudo é apagado. Depois, apaga desejos, endereço, detalhes, rastreio e a conversa com quem a tirou, e marca `left` (booleano, sem horário). O nome e as mensagens que ela enviou a quem tirou ficam até o expurgo: apagá-las mostraria quem era o par. Se o sorteio for desfeito ou refeito, quem tem `left` é removido de vez. O link continua abrindo, para ver quem tirou.
- **Encerramento:** `DELETE /o/{adminToken}`, com confirmação na tela, apaga o grupo inteiro na hora. As duas exclusões rodam em `GroupTransaction`.
- **Retenção:** endereço, detalhes e rastreio são apagados 10 dias após a troca; o resto, 30 dias após. Teto absoluto: 13 meses desde a criação, mesmo que a data mude. `PRAGMA secure_delete = ON` e `wal_checkpoint(TRUNCATE)` após exclusões e expurgo. Entradas vencidas do cache de limites são limpas por tarefa agendada, sem zerar contadores ativos.
- **Deploy:** backups de no máximo 7 dias, com expurgo reaplicado ao restaurar; log de acesso desligado em `/p/` e `/o/` (mascarar só o token não basta: IP e hora também ligam as pontas); `PRIVACY_CONTACT` obrigatório em produção.

Nenhuma medida técnica garante conformidade sozinha: quem publica o sistema é o controlador e precisa informar um contato real.

## Endurecimento após a revisão de segurança
- `messages.created_at` guarda só a data (a ordem vem de `position`): horário exato + log de acesso permitiria ligar as duas pontas. O chat mostra o dia.
- **Par forçado:** o sorteio é recusado se alguma pessoa só tiver um destino possível. `feasibility` ganha `forced_names: string[]`, e `feasible` só é verdadeiro sem travados nem forçados.
- **Transparência:** `participant/Show` ganha `exclusions: { a: string; b: string }[]`. Com `group.draw_version`, cada pessoa vê as restrições e quantas vezes o sorteio foi feito.
- Limites: até 100 pessoas por grupo e 30 desejos por pessoa; IPv6 contado por /64; senha de grupo com 8 caracteres ou mais, com contagem de erros por código em janela longa sem barrar quem acerta.
- Produção: `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, HSTS, proxies confiáveis explícitos, `/p/` e `/o/` fora do log de acesso, sessões fora dos backups.
- Inevitável sem identidade: o organizador pode remover alguém e entrar com o mesmo nome, ou refazer o sorteio. A transparência acima ajuda o grupo a perceber.
- Depois do sorteio, `wishes_count` e `has_address` vão como `null` para o organizador: mudanças ali poderiam apontar quem agiu.
- `participants.created_at` guarda só a data, e o id é aleatório (UUID v4), sem horário embutido como no ULID.
- `name_key` inclui o `group_id` no HMAC; listas ordenam pelo nome decifrado. Nome, regras e local do grupo também são cifrados.
- **Prévia de compartilhamento:** `ShareMeta` escreve Open Graph e Twitter Card no HTML do servidor (`app.blade.php`), por tipo de link; só leva o nome do grupo, nunca nome de participante nem quem tirou quem. Grupo com senha mostra só o nome no convite; links com token e páginas de erro não levam `og:url`.
