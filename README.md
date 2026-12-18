# Amigo Secreto

Sorteio de amigo secreto em que o resultado é realmente secreto. Projeto para o Desafio PHP PI (entrega até 22/12/2026, 23h59).

Requisitos em [docs/briefing.md](docs/briefing.md).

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

Testes, estilo e análise estática: `composer test`.

Como funciona por dentro: [docs/arquitetura.md](docs/arquitetura.md).
