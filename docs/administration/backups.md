# Backups

Railsky does not manage backups itself — there is no in-app "back up now" button and no
built-in scheduled backup job. As the operator of a self-hosted installation, you are
responsible for backing up both pieces below at the infrastructure level.

## What to back up

1. **The PostgreSQL database** — all application data.
2. **`storage/app`** — uploaded files that aren't in the database: passport photos,
   signatures, generated PDFs, authority-report templates/attachments, certificates. Check
   your `.env`'s `FILESYSTEM_DISK` — with the default `local` disk this is
   `storage/app/private` and `storage/app/public`; if you configured S3 or another cloud
   disk instead, back that up via its own provider-side mechanism instead of this
   directory.
3. **`.env`** — contains `APP_KEY` and `QR_ENCRYPTION_KEY`. Losing this file without a
   backup makes existing encrypted data (sessions, and anything encrypted with
   `QR_ENCRYPTION_KEY`) unrecoverable even if the database itself is intact. Store it
   somewhere at least as protected as the database backup (it contains credentials).

You do not need to separately back up `vendor/`, `node_modules/`, or compiled asset
output — all of that is reproducible from the Git repository plus `composer install`/
`npm run build`.

## Retention targets

These mirror the policy described in the project's `CLAUDE.md`:

- Daily backups: keep 30 days
- Monthly backups: keep 12 months
- Soft-deleted records remain recoverable in the app for 90 days before permanent
  deletion (independent of your infrastructure backups)

## Example: daily `pg_dump` via cron

```bash
#!/usr/bin/env bash
# /usr/local/bin/railsky-backup.sh
set -euo pipefail

BACKUP_DIR=/var/backups/railsky
DATE=$(date +%F)

mkdir -p "$BACKUP_DIR"

# Database
PGPASSWORD="$DB_PASSWORD" pg_dump -h 127.0.0.1 -U railsky -d railsky \
  --format=custom --file="$BACKUP_DIR/db-$DATE.dump"

# Uploaded files
tar czf "$BACKUP_DIR/storage-$DATE.tar.gz" -C /path/to/railsky/src storage/app

# Retention: delete daily backups older than 30 days
find "$BACKUP_DIR" -name 'db-*.dump' -mtime +30 -delete
find "$BACKUP_DIR" -name 'storage-*.tar.gz' -mtime +30 -delete
```

```cron
# crontab -e
0 3 * * * /usr/local/bin/railsky-backup.sh >> /var/log/railsky-backup.log 2>&1
```

For the monthly 12-month retention tier, run the same script into a separate directory
(or with a `-mtime +365` cutoff) on the 1st of each month via a second cron entry.

## Restoring

**Database** (into an existing, empty `railsky` database):
```bash
PGPASSWORD="$DB_PASSWORD" pg_restore -h 127.0.0.1 -U railsky -d railsky \
  --clean --if-exists /var/backups/railsky/db-2026-07-01.dump
```

**Uploaded files:**
```bash
tar xzf /var/backups/railsky/storage-2026-07-01.tar.gz -C /path/to/railsky/src
```

After restoring, run `php artisan config:clear && php artisan cache:clear` so the app
doesn't serve stale cached config/data, then verify with a login and a spot-check of a
record that has an attached file (e.g. an employee with a passport photo).

## Manual data export (alternative to a full restore)

Most list views (Employees, InfLines, etc.) have built-in CSV/Excel export actions in
their table header — useful for point-in-time data extracts, but not a substitute for
the database backup above (it only exports what's shown in that specific table, not
relationships, files, or audit history).
