# Imagen de partida, no construida ni publicada en esta fase.
# El contexto es la raíz del repositorio. Antes de usarla hace falta un
# .dockerignore que deje fuera .git, vendor, var, fileadmin y secretos,
# comprobando que no altere la construcción de DDEV.
FROM webdevops/php-nginx:8.4

WORKDIR /app

COPY composer.json composer.lock /app/
COPY packages /app/packages
RUN composer install --no-dev --no-interaction --prefer-dist

COPY . /app
