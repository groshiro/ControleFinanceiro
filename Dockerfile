FROM php:8.2-apache

# Instala dependências do PostgreSQL e ativa pdo_pgsql
RUN apt-get update && apt-get install -y --no-install-recommends \
        libpq-dev \
    && docker-php-ext-install pdo pdo_pgsql \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

# Copia os ficheiros do projeto para a raiz do Apache
COPY . /var/www/html/

# Garante permissões adequadas
RUN chown -R www-data:www-data /var/www/html

EXPOSE 80