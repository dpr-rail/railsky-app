# Updating Railsky

Railsky checks GitHub Releases once a day and, when a newer version exists, shows a
badge in the admin topbar plus a persistent notification to `tenant_admin` users. This
is a **notice only** — Railsky never applies updates automatically. Follow the manual
steps below.

The notice tells you whether the release contains a core/security fix or changes
relevant to your currently enabled modules, based on tags in the release notes
(e.g. `[core]`, `[training_management]`, `[zlb]`).

## Git-based deployments

```bash
git pull
cd src
composer install --no-dev -o
npm install && npm run build
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Restart your queue workers after updating (e.g. `php artisan queue:restart`).

## Docker-based deployments

Railsky does not yet ship an official Dockerfile/docker-compose.yml (tracked as a
separate follow-up). If you've containerized your own deployment, the general pattern
is:

```bash
docker compose pull
docker compose up -d
docker compose exec app php artisan migrate --force
```

Adjust service/container names to your own setup.
