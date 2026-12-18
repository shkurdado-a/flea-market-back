FROM dunglas/frankenphp:1-php8.5

ARG UID=1000
ARG GID=1000

# Системные утилиты: unzip и git нужны Composer для распаковки и установки пакетов
RUN apt-get update \
    && apt-get install -y --no-install-recommends unzip git \
    && rm -rf /var/lib/apt/lists/*

# Расширения PHP: install-php-extensions уже есть в образе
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

# Composer из официального образа
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Пользователь с твоими UID/GID, чтобы файлы в папке проекта не принадлежали root.
# setcap разрешает слушать порт 80 без root.
RUN groupadd -g ${GID} app \
    && useradd -u ${UID} -g ${GID} -m app \
    && setcap CAP_NET_BIND_SERVICE=+eip /usr/local/bin/frankenphp \
    && chown -R app:app /data/caddy /config/caddy

USER app
WORKDIR /app
