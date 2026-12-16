# Copy this file into the Laravel project folder (api) next to artisan, push that folder to GitHub, and point a Docker host at it.
FROM php:8.3-cli
RUN apt-get update && apt-get install -y --no-install-recommends git unzip libzip-dev && docker-php-ext-install pdo_mysql zip bcmath && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /app
COPY . /app
RUN composer install --no-dev --optimize-autoloader --no-interaction && chmod +x deploy-start.sh
EXPOSE 8000
CMD ["sh", "deploy-start.sh"]
