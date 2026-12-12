# Installation

## Quickstart (Docker Compose)

This is the recommended way to run Railsky. It needs Docker and the Docker Compose plugin,
nothing else — Postgres, Redis, the app, its queue worker and scheduler, and a Caddy
webserver (with automatic HTTPS) all come from `docker-compose.yml`.

```bash
git clone https://github.com/dpr-rail/railsky-app.git
cd railsky-app
cp .env.docker.example .env
```

Edit `.env` and set at least:
- `POSTGRES_PASSWORD` — required, pick a real password
- `SITE_ADDRESS` — your domain (e.g. `railsky.example.com`) for automatic HTTPS, or leave
  as `:80` for plain HTTP / behind another reverse proxy
- `APP_URL` — should match how the installation will actually be reached

Then start the stack:

```bash
docker compose pull
docker compose up -d
```

On first boot the `app` container automatically generates an encryption key, runs
migrations, and seeds baseline data including the initial admin account. Retrieve the
generated admin password from the logs:

```bash
docker compose logs app | grep -A2 "Admin user created"
```

Log in at `APP_URL` with `admin@railsky.app` and that password. You'll immediately be
sent to the **Module & Features** setup wizard — see
[`administration/first-steps.md`](administration/first-steps.md).

To pin a specific admin email/password instead of `admin@railsky.app` and a generated
one, set `ADMIN_EMAIL`/`ADMIN_PASSWORD` in `.env` before the first `docker compose up -d`.

Images are published to `ghcr.io/dpr-rail/railsky-app`. Choose the version with `RAILSKY_TAG`
in `.env`: `latest` (newest release), a pinned version such as `0.3.0` or `0.3`, or `edge`
(the current development branch `opensource-single-tenant`). The image runs PHP 8.4. See
[`CHANGELOG.md`](CHANGELOG.md) for what changed between releases.

See [`administration/updating.md`](administration/updating.md) for how to update a
running Docker Compose installation.

## Advanced: manual installation (without Docker)

### Requirements

- PHP 8.2+ (the Docker image ships PHP 8.4)
- PostgreSQL
- Redis
- Node.js/npm (asset build)

### Steps

```bash
git clone https://github.com/dpr-rail/railsky-app.git
cd railsky-app
composer install
npm install && npm run build

cp .env.example .env
php artisan key:generate
```

### Configure `.env`

`.env.example` ships with Laravel's own skeleton defaults, not Railsky's — you need to
change several values yourself, not just fill in the blanks:

**Database** — defaults to SQLite; switch to PostgreSQL:
```
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=railsky
DB_USERNAME=railsky
DB_PASSWORD=<your password>
```

Create the database and role first if they don't exist yet:
```bash
sudo -u postgres createuser --pwprompt railsky
sudo -u postgres createdb --owner=railsky railsky
```

**Cache and sessions** — default to the `database` driver, which works but doesn't
match the Redis-backed setup this project is built around; set explicitly if you want
Redis:
```
CACHE_STORE=redis
SESSION_DRIVER=redis
REDIS_HOST=127.0.0.1
REDIS_PORT=6379
REDIS_PASSWORD=<if your Redis instance requires one, otherwise leave as null>
```

**QR encryption key** — required for the mobile app onboarding flow (QR-code device
pairing); the app throws on QR generation if this is left blank:
```
QR_ENCRYPTION_KEY=<64 hex characters>
```
Generate one with:
```bash
php -r "echo bin2hex(random_bytes(32));"
```

**App URL** — set `APP_URL` to the actual domain/URL this installation will be reached
at (used for generated links in emails, the QR onboarding payload, and the Reservail
webhook URL shown in Settings):
```
APP_URL=https://railsky.example.com
```

### Run migrations, seed baseline data, and start

```bash
php artisan migrate
php artisan db:seed
php artisan serve
```

`db:seed` creates the initial admin account (`admin@railsky.app` unless overridden via
`ADMIN_EMAIL`) — it prints a generated password to the console unless you set
`ADMIN_PASSWORD` in `.env` beforehand. Without this step there is no way to log in.

For production, also run a queue worker and the scheduler (both required — background
jobs like authority-report emails and scheduled commands like the Reservail order pull
inspection reminders and scheduled report e-mails won't run otherwise):
```bash
php artisan queue:work &
php artisan schedule:work &
```
(use a real process supervisor such as systemd or supervisord instead of `&` in production)

On first login, every user is redirected to the **Module & Features** setup wizard
(`/module-settings`) until an admin enables the relevant modules and saves —
this is enforced by `EnsureSetupCompleted` middleware and only needs to happen once. This
is the same wizard Docker installations go through after their first login.

Continue with [`administration/first-steps.md`](administration/first-steps.md) for the
setup wizard walkthrough and creating your first records/users.

### Common problems

**`SQLSTATE[08006] could not connect to server`** — PostgreSQL isn't running, or
`DB_HOST`/`DB_PORT` don't match how it's listening. Check `pg_isready -h 127.0.0.1 -p
5432` and that `postgresql.conf`'s `listen_addresses` includes the host you're
connecting from.

**`SQLSTATE[28P01] password authentication failed`** — the `railsky` role's password in
`.env` doesn't match what you set with `createuser`/`ALTER ROLE ... PASSWORD`, or
`pg_hba.conf` is set to `peer`/`trust` auth in a way that conflicts with password auth
for TCP connections. Confirm with `psql -h 127.0.0.1 -U railsky -d railsky`.

**`No application encryption key has been specified`** — `php artisan key:generate` was
skipped, or `.env` wasn't copied from `.env.example` before running it.

**QR-code generation fails / mobile onboarding doesn't work** — `QR_ENCRYPTION_KEY` is
blank or not exactly 64 hex characters (32 bytes). Regenerate with the command above and
make sure nothing truncated it when pasting into `.env`.

**Blank page / 500 with no visible error** — `APP_DEBUG=false` hides the real error.
Temporarily set `APP_DEBUG=true` in `.env`, reproduce, check `storage/logs/laravel.log`,
then set it back to `false` before exposing the instance publicly (a debug page leaks
stack traces, `.env` values, and internal paths).

**Permission errors writing to `storage/` or `bootstrap/cache/`** — the web server user
(e.g. `www-data`) needs write access to these directories:
```bash
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R 775 storage bootstrap/cache
```

**Assets look unstyled / missing** — `npm run build` wasn't run, or was run before
`composer install` finished generating Filament's asset manifest. Re-run both in order
(`composer install` then `npm install && npm run build`) and hard-refresh the browser.
