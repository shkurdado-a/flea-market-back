# syntax=docker/dockerfile:1

# --- base: PHP runtime shared by every stage ---------------------------------
FROM dunglas/frankenphp:1-php8.5 AS base

ARG UID=1000
ARG GID=1000

# Security updates published after the base image was built
RUN apt-get update \
    && apt-get upgrade -y \
    && rm -rf /var/lib/apt/lists/*

# PHP extensions: install-php-extensions ships with the image
RUN install-php-extensions \
    pdo_pgsql \
    redis \
    intl \
    zip \
    gd \
    exif \
    pcntl \
    bcmath \
    opcache

# An unprivileged user. In dev its UID/GID match the host user, so project
# files are not owned by root.
RUN groupadd -g ${GID} app \
    && useradd -u ${UID} -g ${GID} -m app \
    && chown -R app:app /app /data/caddy /config/caddy

WORKDIR /app

# --- dev: tooling only, the code is mounted as a volume -----------------------
FROM base AS dev

# System utilities: Composer needs unzip and git to download and install packages
RUN apt-get update \
    && apt-get install -y --no-install-recommends unzip git \
    && rm -rf /var/lib/apt/lists/*

# Composer from the official image
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# setcap lets FrankenPHP listen on port 80 without root.
RUN setcap CAP_NET_BIND_SERVICE=+eip /usr/local/bin/frankenphp

USER app

# --- build: installs production dependencies, never shipped -------------------
FROM dev AS build

# Dependencies first, so this layer is reused until the lockfile changes.
# No scripts and no autoloader yet: the application code is not there.
COPY --chown=app:app composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction

COPY --chown=app:app . .
RUN composer dump-autoload --no-dev --optimize --no-interaction

# --- prod: the artifact, code and dependencies inside -------------------------
FROM base AS prod

RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

COPY --from=build --chown=app:app /app /app
COPY --chmod=755 docker/entrypoint.sh /usr/local/bin/entrypoint

# An unprivileged port needs no capabilities; TLS ends at the reverse proxy.
# Logs go to stderr, where the container runtime collects them.
ENV SERVER_NAME=:8080 \
    LOG_CHANNEL=stderr

USER app

EXPOSE 8080

HEALTHCHECK --interval=10s --timeout=3s --start-period=10s --retries=3 \
    CMD curl -fsS -o /dev/null http://127.0.0.1:8080/up || exit 1

# One image, three roles: the default command serves HTTP; override it with
# `php artisan queue:work` for a worker or `php artisan migrate --force` for migrations.
ENTRYPOINT ["entrypoint"]
CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile", "--adapter", "caddyfile"]
