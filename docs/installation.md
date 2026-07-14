# Installation

## Requirements

- PHP 8.2+
- PostgreSQL
- Redis
- Node.js/npm (asset build)

## Steps

```bash
cd src
composer install
npm install && npm run build

cp .env.example .env
php artisan key:generate
```

Configure `.env` for your database (PostgreSQL — see `DB_*` variables) and Redis
(`REDIS_*`, `CACHE_STORE=redis`, `SESSION_DRIVER=redis`).

```bash
php artisan migrate
php artisan serve
```

On first login, every user is redirected to the **Module & Features** setup wizard
(`/module-settings`) until an admin enables the relevant modules and saves —
this is enforced by `EnsureSetupCompleted` middleware and only needs to happen once.

## Docker

Not yet packaged — see [`administration/updating.md`](administration/updating.md) for
the current state and the git-based installation/update path in the meantime.
