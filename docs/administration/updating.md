# Updating Railsky

Railsky checks GitHub Releases once a day and, when a newer version exists, shows a
badge in the admin topbar plus a persistent notification to `tenant_admin` users. This
is a **notice only** — Railsky never applies updates automatically. Follow the manual
steps below.

The notice tells you whether the release contains a core/security fix or changes
relevant to your currently enabled modules, based on tags at the start of each release
note bullet, e.g.:

```
- [core] Fixed a session-fixation issue in the login guard
- [training_management] New required field on learning unit types
- [infrastructure_module][zlb] Fixed PIN validity not being respected
```

A bullet tagged `[core]` affects every installation regardless of which modules are
enabled; module/feature-tagged bullets only matter if that module/feature is active on
your installation (Administration → Settings → Module & Features).

## Before you update

**Back up first** — see [`backups.md`](backups.md). Migrations run against your live
database; if a migration fails partway through or a new release has a bug, you want a
restore point from immediately before the update, not from your last scheduled backup.

Check the release notes for anything marked as a breaking change or requiring manual
steps (e.g. a new required `.env` variable) — these are called out explicitly in the
release body, not just tagged with a module code.

## Docker Compose deployments

```bash
docker compose pull
docker compose up -d
```

That's it — migrations, seeding, and cache rebuilding all run automatically via the
`app` container's entrypoint on every start, including after an update. There is no
separate `docker compose exec app php artisan migrate --force` step to run yourself.

Take a database volume snapshot before pulling (see
[`backups.md`](backups.md#docker-compose-installations));
if a migration in the new image fails, the `app` container will keep restarting/crash-
looping rather than silently limping along, which is your signal to check
`docker compose logs app` and follow the migration-failure guidance below.

To roll back, set `RAILSKY_TAG` in `.env` back to the previous tag and
`docker compose up -d` again; restore the pre-update database backup first if that
release's migrations don't cleanly reverse (see below).

## Git-based deployments

```bash
git pull
composer install --no-dev -o
npm install && npm run build
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Restart your queue workers after updating (e.g. `php artisan queue:restart`).

### If a migration fails

`php artisan migrate --force` stops at the first failing migration; migrations already
applied earlier in the same run stay applied (Laravel does not auto-rollback a batch on
failure). To recover:

1. Read the error — most failures are either a data conflict (e.g. a `NOT NULL` column
   being added to a table with existing rows and no default) or a permissions issue on
   the database user.
2. If the migration can be safely re-run after fixing the underlying data, fix it and
   re-run `php artisan migrate --force`.
3. If you need to undo the migrations from this update entirely:
   ```bash
   php artisan migrate:rollback --step=<number of migrations this release added>
   ```
   Find the number by checking how many new files landed in `database/migrations/`
   compared to your previous version (`git diff <old-tag> <new-tag> --stat -- database/migrations`).
4. As a last resort, restore the database backup you took before updating and retry the
   update once the underlying issue is understood.

Do not run `php artisan migrate:fresh` on a production database — it drops every table.

### If the app is broken after updating

```bash
git log --oneline -5              # confirm what you actually pulled
git checkout <previous-tag>       # roll back the code
composer install --no-dev -o
php artisan migrate:rollback --step=<N>   # only if this release's migrations ran
php artisan config:clear && php artisan cache:clear
```

Then restore the pre-update database backup if the rolled-back migrations don't cleanly
reverse the schema (some migrations, especially ones that drop columns, discard data on
`down()` that `rollback` cannot bring back).

