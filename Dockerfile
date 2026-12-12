# syntax=docker/dockerfile:1

# ---- Stage 1: composer dependencies ----
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install \
      --no-dev --no-scripts --no-interaction --no-progress \
      --optimize-autoloader --ignore-platform-reqs

# ---- Stage 2: frontend asset build ----
FROM node:22-bookworm-slim AS assets
WORKDIR /app
# Puppeteer's own postinstall Chromium download is irrelevant for a build-only
# stage and would just waste time/bandwidth; the runtime stage uses the
# distro-packaged Chromium instead (see the runtime stage below).
ENV PUPPETEER_SKIP_DOWNLOAD=true
COPY package.json package-lock.json ./
RUN npm ci
COPY . .
# Tailwind's theme CSS imports vendor/filament/filament/resources/css/theme.css
# directly - needs to exist at build time, not just in the final runtime stage.
COPY --from=vendor /app/vendor ./vendor
RUN npm run build

# ---- Stage 3: application runtime ----
FROM php:8.4-fpm-bookworm AS runtime

RUN apt-get update && apt-get install -y --no-install-recommends \
      libpq-dev \
      gosu \
      rsync \
      postgresql-client \
      chromium \
      fonts-liberation \
      ca-certificates \
      pdftk \
    && curl -sSLf \
      https://github.com/mlocati/docker-php-extension-installer/releases/latest/download/install-php-extensions \
      -o /usr/local/bin/install-php-extensions \
    && chmod +x /usr/local/bin/install-php-extensions \
    && install-php-extensions pdo_pgsql bcmath gd zip intl exif redis opcache \
    && apt-get purge -y --auto-remove libpq-dev \
    && rm -rf /var/lib/apt/lists/*

# Node is only needed at runtime because Spatie\Browsershot shells out to a
# small Puppeteer script (via `node`) for every certificate PDF render.
COPY --from=assets /usr/local/bin/node /usr/local/bin/node
COPY --from=assets /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -sf /usr/local/lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm

ENV PUPPETEER_SKIP_DOWNLOAD=true \
    PUPPETEER_EXECUTABLE_PATH=/usr/bin/chromium \
    BROWSERSHOT_NO_SANDBOX=true

WORKDIR /var/www/html

COPY . .
COPY --from=vendor /app/vendor ./vendor
COPY --from=assets /app/public/build ./public/build

# Production-only node_modules, just enough for Browsershot's `require('puppeteer')`.
RUN npm ci --omit=dev && npm cache clean --force

RUN php artisan package:discover --ansi

# A named volume mounted at public/ only inherits image content the first time
# it's created; on every later boot it already has old content and masks
# whatever ships in the new image. Keep a pristine copy outside that mount
# point so the entrypoint can resync the built assets into the volume on
# every boot. storage/ deliberately has no such skeleton copy: it holds real
# user data (uploads, generated certificates, the persisted app key) that
# must never be touched by a --delete resync — the entrypoint only ensures
# the handful of empty framework directories Laravel needs exist there.
RUN cp -a public /var/www/public-skeleton \
    && chown -R www-data:www-data /var/www/html /var/www/public-skeleton

COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

ENTRYPOINT ["entrypoint.sh"]
CMD ["php-fpm"]
