# Imagen de partida, no construida ni publicada en esta fase.
# El contexto es la raíz del repositorio. Antes de usarla hace falta un
# .dockerignore que deje fuera .git, vendor, var, fileadmin y secretos,
# comprobando que no altere la construcción de DDEV.
FROM webdevops/php-nginx:8.4

RUN apt-get update \
    && apt-get install -y --no-install-recommends ffmpeg poppler-utils \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /app

COPY composer.json composer.lock /app/
COPY packages /app/packages
RUN composer install --no-dev --no-interaction --prefer-dist

COPY . /app
