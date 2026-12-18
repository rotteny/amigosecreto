# Caixa Secreta

Sorteio de amigo secreto em que o resultado é realmente secreto: nem quem organiza, nem quem copia o banco de dados descobre quem tirou quem. Projeto para o Desafio PHP PI.

Laravel 13, Inertia 3, Vue 3, Tailwind 4 e SQLite.

## O que faz

- Quem organiza cria o grupo (regras, valor, local, data, prazo e senha opcional) e recebe um link de administração e um código de convite.
- Cada pessoa entra com o código, informa um nome ou apelido e recebe um link só dela. Não há cadastro.
- Quem organiza pode remover pessoas, trancar o grupo, criar exclusões ("casal não se tira"), sortear, desfazer o sorteio e sortear de novo.
- Cada pessoa monta a lista de desejos com links e informa endereço e detalhes de entrega, visíveis só para ela e para quem a tirou.
- Depois do sorteio, quem presenteia conversa com quem recebe sem se identificar e avisa quando comprou ou enviou.
- Cada pessoa baixa ou apaga os próprios dados, e quem organiza apaga o grupo inteiro quando quiser.

## Diferenciais

- **Envelope por pessoa.** Cada resultado é selado com a chave pública de quem tirou (`crypto_box_seal`). A chave privada fica cifrada com uma chave derivada do link pessoal, e o banco só guarda o hash do link. Uma cópia do banco, mesmo com a `APP_KEY`, não revela os pares.
- **Sorteio justo que sempre termina.** Primeiro, permutações uniformes; se as exclusões forem apertadas demais, emparelhamento em grafo bipartido, que acha solução sempre que ela existe.
- **Sorteio impossível explicado.** O erro diz quais pessoas travam. Também é recusado o sorteio em que as exclusões deixam alguém com um único destino possível, porque o par já seria conhecido.
- **Vazamento testado.** Um teste troca todos os pares e confere que nenhuma página muda antes de a pessoa pedir para ver quem tirou.

## Limites honestos

- Quem controla o servidor em execução pode alterar o código e capturar links em uso. O envelope protege o banco e os backups.
- O link pessoal basta para ver quem a pessoa tirou, os desejos e o endereço dela. Não compartilhe.
- Link perdido não tem recuperação. Antes do sorteio, a pessoa é removida e entra de novo; depois, é preciso desfazer o sorteio.
- Com 3 participantes só há dois resultados possíveis: quem vê o próprio resultado deduz o resto.
- Quem organiza pode refazer o sorteio, ou remover alguém e entrar com o mesmo nome. A página de cada pessoa mostra as exclusões e quantas vezes o sorteio foi feito.

## Privacidade

- Não pede e-mail, telefone nem CPF, e não usa analytics nem serviços de terceiros.
- Nomes, desejos, endereços, mensagens e dados do grupo ficam cifrados no banco.
- Endereço e rastreio são apagados 10 dias após o evento; o grupo, 30 dias após, e nunca passa de 13 meses.
- A página `/privacidade` explica tudo e mostra o contato definido em `PRIVACY_CONTACT`. Quem publica o sistema é o responsável pelos dados.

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

## Em produção

1. No `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` com https, `SESSION_SECURE_COOKIE=true` e `PRIVACY_CONTACT` com um contato real. Atrás de proxy, `TRUSTED_PROXIES` com o IP ou a rede dele.
2. Cron a cada minuto para `php artisan schedule:run`. Sem ele, os dados não são apagados no prazo.
3. No servidor web, desligue o log de acesso em `/p/` e `/o/`: as URLs contêm os links secretos.
4. Guarde backups por no máximo 7 dias, sem `storage/framework/sessions`, e rode `php artisan groups:purge` ao restaurar.
5. Rode `php artisan deploy:check`: ele avisa o que ficou faltando no `.env`.

Para testar o agendador localmente, use `php artisan schedule:work`.

## Testes

```bash
php artisan test                        # todos
php artisan test --filter="1.000"       # 1.000 sorteios seguidos em cada cenário
composer test                           # estilo, análise estática e testes
```

Os 1.000 sorteios rodam sem exclusões, com 3 pessoas, com casais que não se tiram e num caso em que o acerto por tentativa é praticamente impossível.
