#!/usr/bin/env bash
set -euo pipefail

APP_DIR=/var/www/html
STORAGE_DIR="$APP_DIR/storage"
SECRETS_FILE="$STORAGE_DIR/app/docker/generated-secrets.env"

log() { echo "[entrypoint] $*"; }

# --- 1. Ensure the storage volume has the directory skeleton Laravel expects. ---
# storage/ is a named volume holding real user data (uploads, generated
# certificates, the secrets file below) — never resync/delete it wholesale,
# only make sure the empty framework directories it needs actually exist.
mkdir -p \
  "$STORAGE_DIR"/app/public \
  "$STORAGE_DIR"/app/docker \
  "$STORAGE_DIR"/framework/cache/data \
  "$STORAGE_DIR"/framework/sessions \
  "$STORAGE_DIR"/framework/testing \
  "$STORAGE_DIR"/framework/views \
  "$STORAGE_DIR"/logs
chown -R www-data:www-data "$STORAGE_DIR"

# --- 2. Generate APP_KEY / QR_ENCRYPTION_KEY once, then persist and reuse them. ---
# Regenerating either on every restart would invalidate all sessions and make
# any `encrypted`-cast column permanently undecryptable. If the operator set
# these directly (compose env_file), that always wins over anything generated
# here; nothing is written to disk in that case.
valid_app_key() {
  case "${1:-}" in
    base64:*) [ "$(printf '%s' "${1#base64:}" | base64 -d 2>/dev/null | wc -c)" -eq 32 ] ;;
    *) [ "${#1}" -eq 32 ] ;;
  esac
}
valid_qr_key() { printf '%s' "${1:-}" | grep -Eq '^[0-9a-fA-F]{64}$'; }

# An operator-supplied value that is not a usable key is ignored (and logged)
# instead of crashing every request; values from the secrets file only fill
# in what the environment does not provide validly.
if [ -n "${APP_KEY:-}" ] && ! valid_app_key "$APP_KEY"; then
  log "WARNING: APP_KEY from the environment is not a valid key (expected base64: + 32 bytes) - ignoring it."
  APP_KEY=""
fi
if [ -n "${QR_ENCRYPTION_KEY:-}" ] && ! valid_qr_key "$QR_ENCRYPTION_KEY"; then
  log "WARNING: QR_ENCRYPTION_KEY from the environment is not 64 hex characters - ignoring it."
  QR_ENCRYPTION_KEY=""
fi

if [ -f "$SECRETS_FILE" ]; then
  file_app_key="$(grep -m1 '^APP_KEY=' "$SECRETS_FILE" | cut -d= -f2- || true)"
  file_qr_key="$(grep -m1 '^QR_ENCRYPTION_KEY=' "$SECRETS_FILE" | cut -d= -f2- || true)"
  if [ -z "${APP_KEY:-}" ] && valid_app_key "$file_app_key"; then APP_KEY="$file_app_key"; fi
  if [ -z "${QR_ENCRYPTION_KEY:-}" ] && valid_qr_key "$file_qr_key"; then QR_ENCRYPTION_KEY="$file_qr_key"; fi
fi

secrets_changed=false

if [ -z "${APP_KEY:-}" ]; then
  APP_KEY="base64:$(openssl rand -base64 32)"
  secrets_changed=true
  log "Generated APP_KEY"
fi

if [ -z "${QR_ENCRYPTION_KEY:-}" ]; then
  QR_ENCRYPTION_KEY="$(openssl rand -hex 32)"
  secrets_changed=true
  log "Generated QR_ENCRYPTION_KEY"
fi

if [ "$secrets_changed" = true ]; then
  cat > "$SECRETS_FILE" <<EOF
APP_KEY=$APP_KEY
QR_ENCRYPTION_KEY=$QR_ENCRYPTION_KEY
EOF
  chown www-data:www-data "$SECRETS_FILE"
  chmod 600 "$SECRETS_FILE"
  log "Persisted generated secrets to $SECRETS_FILE — back this file up (it's on the app_storage volume, covered by the normal storage backup)."
fi

export APP_KEY QR_ENCRYPTION_KEY

# --- 3. Wait for Postgres and Redis to accept connections. ---
wait_for_tcp() {
  local host="$1" port="$2" name="$3" tries=0
  until (exec 3<>"/dev/tcp/$host/$port") 2>/dev/null; do
    exec 3>&- 2>/dev/null || true
    tries=$((tries + 1))
    if [ "$tries" -ge 60 ]; then
      log "Timed out waiting for $name ($host:$port)"
      exit 1
    fi
    log "Waiting for $name ($host:$port)..."
    sleep 2
  done
  exec 3>&- 2>/dev/null || true
}

wait_for_tcp "${DB_HOST:-postgres}" "${DB_PORT:-5432}" postgres
until pg_isready -h "${DB_HOST:-postgres}" -p "${DB_PORT:-5432}" -U "${DB_USERNAME:-railsky}" -q; do
  log "Waiting for postgres to accept queries..."
  sleep 2
done
wait_for_tcp "${REDIS_HOST:-redis}" "${REDIS_PORT:-6379}" redis

# --- 4. Only the primary web-facing container migrates/seeds/rebuilds caches, ---
# so the app/queue-worker/scheduler containers booting simultaneously don't
# race each other running the same migrations.
if [ "${CONTAINER_ROLE:-app}" = "app" ]; then
  log "Syncing built assets into the public/ volume..."
  rsync -a --delete /var/www/public-skeleton/ "$APP_DIR/public/"

  log "Running migrations..."
  gosu www-data php artisan migrate --force

  log "Seeding baseline data (idempotent)..."
  for seeder in \
    RolesAndPermissionsSeeder \
    TrainingManagementRolesAndPermissionsSeeder \
    InstalledModuleSeeder \
    AdminSeeder \
    InfVehicleTypeSeeder
  do
    gosu www-data php artisan db:seed --class="$seeder" --force
  done

  gosu www-data php artisan storage:link || true
  gosu www-data php artisan config:cache
  gosu www-data php artisan route:cache
  gosu www-data php artisan view:cache
fi

log "Starting: $*"
exec gosu www-data "$@"
