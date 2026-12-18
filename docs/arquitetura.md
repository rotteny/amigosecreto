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
1. Ao entrar, o servidor gera um par de chaves `crypto_box` para o participante. A pública fica em claro. A privada é cifrada (`crypto_secretbox`) com uma chave derivada por Argon2id de `token || PIN`, com salt próprio.
2. No sorteio, o servidor sela (`crypto_box_seal`) para a chave pública de cada pessoa um payload de **tamanho fixo** com versão do sorteio e id de quem ela tirou. Só isso é gravado, em `sealed_match`.
3. Na revelação, token + PIN abrem a chave privada, que abre o envelope. PIN errado é detectado pela autenticação do `secretbox`.

Consequências:
- Uma cópia do banco, mesmo com a `APP_KEY`, não revela pares: falta o token, que tem 256 bits. Por isso o PIN curto não é o elo fraco; contra tentativa online existe rate limit.
- O organizador não vê pares em nenhuma tela.
- PIN esquecido não tem recuperação. Antes do sorteio a pessoa pode ser removida e entrar de novo; depois, só refazendo o sorteio sem ela.
- **Limite honesto:** quem controla o servidor em execução pode alterar o código ou capturar token e PIN em uso. O cofre protege o banco e os backups, não contra um servidor malicioso.

### O que NÃO pode vazar o par por outro caminho
- `messages` e `gift_status` pertencem a quem **recebe**; nunca gravar id de quem presenteia. A autoria é só o lado: `giver` ou `receiver`.
- Nenhum log, evento, exceção ou timestamp pode ligar as duas pontas. O participante que abre o cofre não tem nada atualizado na própria linha.
- O cofre aberto fica em sessão cifrada (`SESSION_ENCRYPT=true`), expira em 30 min e guarda o id de quem foi tirado amarrado ao participante e à versão do sorteio.
- Páginas com token: `Referrer-Policy: no-referrer`, `X-Robots-Tag: noindex`, `Cache-Control: no-store`.

## Sorteio
- Embaralhamento com `random_int`. Primeiro, amostragem por rejeição (permutação uniforme aceita se respeitar todas as regras), com número limitado de tentativas.
- Esgotadas as tentativas, emparelhamento bipartido aleatorizado (caminhos aumentantes): sempre termina e encontra solução se houver.
- Sem emparelhamento perfeito, o sorteio é impossível: o erro traz os nomes do conjunto que trava (violação de Hall) para o organizador ajustar as exclusões.
- Transação com trava da linha do grupo. Sortear tranca o grupo. Refazer incrementa `draw_version`, troca todos os envelopes e apaga mensagens e status de presente.
- Viabilidade é checada também ao editar exclusões, antes do sorteio.

## Dados
- **groups**: `code` (6 caracteres sem ambíguos, único), `admin_token_hash`, `name`, `rules`, `gift_value_cents?`, `location?` (local da troca), `join_deadline?`, `event_date`, `password_hash?`, `locked_at?`, `draw_version` (0 = não sorteado), `drawn_at?`
- **participants**: ULID, `group_id`, `name` (único no grupo, sem diferenciar maiúsculas), `token_hash`, `public_key`, `encrypted_secret_key`, `kdf_salt`, `sealed_match?`, `address?` e `delivery_notes?` (cast `encrypted`), `gift_status` (`none|bought|shipped|received`) e `tracking_code?` (cifrado): o presente que a pessoa vai **receber**
- **exclusions**: `group_id`, `participant_a_id`, `participant_b_id` (par simétrico, único, ids ordenados)
- **wishes**: `participant_id`, `title`, `description?`, `links` (JSON, até 5, só http/https)
- **messages**: `receiver_id`, `side` (`giver|receiver`), `body` (cifrado), `created_at`

Expurgo: comando agendado apaga grupo e tudo ligado a ele 30 dias após `event_date`.

## Regras
- Mínimo de 3 participantes para sortear.
- Entrar exige: código válido, grupo destrancado, não sorteado, dentro do prazo e senha certa, se houver.
- Remover participante e editar exclusões, só antes do sorteio. Depois, o caminho é "Desfazer sorteio" (volta a `drawn_at = null`, apaga envelopes, mensagens e status), mudar e sortear de novo.
- O organizador vê nomes, tamanho da lista de desejos (contagem) e se há endereço (sim/não). Não vê endereço, desejos nem mensagens.
- Desejos, endereço e detalhes só aparecem para a própria pessoa e para quem a tirou, com o cofre aberto.
- Rate limit: entrada por IP e por código; PIN 5 erros a cada 15 min por participante; criação e mensagens por IP.

## HTTP e páginas Inertia
Erros de ação via flash `toast: {type: 'success'|'error', message}`; validação pelos `errors` do Inertia. Datas em ISO `YYYY-MM-DD`.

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
