FROM php:8.3-cli

RUN apt-get update && apt-get install -y \
    git \
    unzip \
    libzip-dev \
    libonig-dev \
    && docker-php-ext-install zip pdo_mysql mbstring \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

COPY . .

RUN composer install --no-dev --optimize-autoloader --no-interaction --no-scripts --ignore-platform-reqs

EXPOSE 8080

CMD ["sh", "-c", "echo 'Starting Laravel server...' && php artisan config:clear && php artisan route:clear && exec php artisan serve --host=0.0.0.0 --port=${PORT:-8080}"]