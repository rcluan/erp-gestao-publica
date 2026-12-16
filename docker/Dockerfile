# syntax=docker/dockerfile:1
# Imagem única da aplicação (web, fila, scheduler). FrankenPHP = Caddy + PHP num só processo.
FROM dunglas/frankenphp:1-php8.4 AS base

RUN install-php-extensions \
      pdo_pgsql pgsql redis intl zip gd bcmath pcntl exif opcache

# Cliente PostgreSQL (pg_dump p/ exportação de dados por órgão) e zip
RUN apt-get update \
    && apt-get install -y --no-install-recommends postgresql-client zip \
    && rm -rf /var/lib/apt/lists/*

COPY docker/php/app.ini $PHP_INI_DIR/conf.d/zz-app.ini

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

ARG UID=1000
ARG GID=1000
RUN groupadd -g ${GID} app && useradd -u ${UID} -g app -m app \
    && mkdir -p /config/psysh \
    && chown -R app:app /data/caddy /config/caddy /config/psysh

WORKDIR /app
# Porta não privilegiada para rodar sem root
ENV SERVER_NAME=:8080 \
    COMPOSER_HOME=/tmp/composer
USER app
EXPOSE 8080

# ---- dev: código montado via volume ----
FROM base AS dev
ENV APP_ENV=local

# ---- prod: código copiado na imagem (usado no futuro em IaC) ----
FROM base AS prod
ENV APP_ENV=production
COPY --chown=app:app . /app
RUN composer install --no-dev --optimize-autoloader --no-interaction \
    && php artisan filament:assets
