# Amigo Secreto

Sorteio de amigo secreto em que o resultado é realmente secreto: nem quem organiza, nem quem copia o banco de dados descobre quem tirou quem. Projeto para o Desafio PHP PI.

Laravel 13, Inertia 3, Vue 3, Tailwind 4 e SQLite.

## O que faz

- Quem organiza cria o grupo (regras, valor, local, data, prazo e senha opcional) e recebe um link de administração e um código de convite.
- Cada pessoa entra com o código, escolhe um PIN de 6 dígitos e recebe um link só dela. Não há cadastro.
- Quem organiza pode remover pessoas, trancar o grupo, criar exclusões ("casal não se tira"), sortear, refazer e desfazer.
- Cada pessoa monta a lista de desejos com links e informa endereço e detalhes de entrega, visíveis só para ela e para quem a tirou.
- Depois do sorteio, quem presenteia conversa com quem recebe sem se identificar e avisa quando comprou ou enviou.
- O grupo e tudo ligado a ele são apagados 30 dias após o evento (precisa do agendador do Laravel: `php artisan schedule:work`, ou cron em produção).

## Diferenciais

- **Cofre por pessoa.** Cada resultado é selado com a chave pública de quem tirou (`crypto_box_seal`). A chave privada fica cifrada com Argon2id sobre token + PIN, e nenhum dos dois é gravado. Uma cópia do banco, mesmo com a `APP_KEY`, não revela os pares.
- **Sorteio justo que sempre termina.** Primeiro, permutações uniformes; se as exclusões forem apertadas demais, emparelhamento em grafo bipartido, que acha solução sempre que ela existe.
- **Sorteio impossível explicado.** O erro diz exatamente quais pessoas travam.
- **Vazamento testado.** Um teste troca todos os pares e confere que nenhuma página com cofre fechado muda.

## Limites honestos

- Quem controla o servidor em execução pode alterar o código e capturar token e PIN em uso. O cofre protege o banco e os backups.
- PIN esquecido não tem recuperação. Antes do sorteio, a pessoa é removida e entra de novo; depois, é preciso desfazer o sorteio.
- Com 3 participantes só há dois resultados possíveis: quem abre o próprio cofre deduz o resto.
- Quem organiza pode criar exclusões a ponto de sobrar um único resultado.
- O link pessoal é a chave: quem tiver o link vê os desejos e o endereço daquela pessoa, mas não quem ela tirou.

Detalhes em [docs/arquitetura.md](docs/arquitetura.md); requisitos em [docs/briefing.md](docs/briefing.md).

## Como rodar

Precisa de PHP 8.4.1+ (com `sodium`, `intl` e `pdo_sqlite`), Composer e Node 22+.

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate
npm run build
php artisan serve
```

Depois, abra http://localhost:8000.

## Testes

```bash
php artisan test                        # todos
php artisan test --filter="1.000"       # 1.000 sorteios seguidos em cada cenário
composer test                           # estilo, análise estática e testes
```

Os 1.000 sorteios rodam sem exclusões, com 3 pessoas, com casais que não se tiram e num caso em que o acerto por tentativa é praticamente impossível.
