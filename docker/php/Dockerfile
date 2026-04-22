FROM php:8.2-fpm

RUN apt-get update && apt-get install -y \
    cron \
    libpq-dev \
    librabbitmq-dev \
    libicu-dev \
    libzip-dev \
    unzip \
    git \
    && rm -rf /var/lib/apt/lists/*

RUN docker-php-ext-install \
    pdo_pgsql \
    intl \
    zip \
    && pecl install amqp \
    && docker-php-ext-enable amqp

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/app

EXPOSE 9000
CMD ["php-fpm"]
