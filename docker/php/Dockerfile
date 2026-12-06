FROM php:8.4-fpm-bookworm

RUN apt-get update && apt-get install -y \
    git unzip curl \
    libpq-dev libzip-dev libicu-dev \
    libonig-dev libpng-dev \
    && docker-php-ext-install \
    pdo_pgsql pgsql mbstring \
    bcmath zip intl gd opcache \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 \
    /usr/bin/composer /usr/bin/composer

COPY docker/php/entrypoint.sh /usr/local/bin/multiverse-entrypoint
RUN chmod +x /usr/local/bin/multiverse-entrypoint

COPY docker/php/uploads.ini /usr/local/etc/php/conf.d/99-uploads.ini

RUN groupadd -g 1000 laravel \
    && useradd -u 1000 -g laravel \
    -m -s /bin/bash laravel

RUN git config --system --add safe.directory /var/www/html

WORKDIR /var/www/html
RUN mkdir -p vendor && chown laravel:laravel vendor

USER laravel

ENTRYPOINT ["/usr/local/bin/multiverse-entrypoint"]
CMD ["php-fpm"]

EXPOSE 9000
