FROM dunglas/frankenphp:1-php8.5

ARG UID=1000
ARG GID=1000

# System utilities: Composer needs unzip and git to download and install packages
RUN apt-get update \
    && apt-get install -y --no-install-recommends unzip git \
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

# Composer from the official image
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# A user with the host UID/GID, so project files are not owned by root.
# setcap lets FrankenPHP listen on port 80 without root.
RUN groupadd -g ${GID} app \
    && useradd -u ${UID} -g ${GID} -m app \
    && setcap CAP_NET_BIND_SERVICE=+eip /usr/local/bin/frankenphp \
    && chown -R app:app /data/caddy /config/caddy

USER app
WORKDIR /app
