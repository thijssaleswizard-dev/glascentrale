FROM php:8.3-fpm-alpine

ARG UID=1000
ARG GID=1000

RUN apk add --no-cache \
    bash \
    curl \
    git \
    icu-dev \
    libzip-dev \
    oniguruma-dev \
    shadow \
    sqlite \
    sqlite-dev \
    unzip \
    zip \
    && docker-php-ext-install -j$(nproc) \
        bcmath \
        intl \
        mbstring \
        opcache \
        pdo \
        pdo_mysql \
        pdo_sqlite \
        zip \
    && groupmod -o -g ${GID} www-data \
    && usermod -o -u ${UID} -g www-data www-data

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY docker/php/php.ini /usr/local/etc/php/conf.d/99-gcn.ini
COPY docker/php/entrypoint.sh /usr/local/bin/gcn-entrypoint
RUN sed -i 's/\r$//' /usr/local/bin/gcn-entrypoint && chmod +x /usr/local/bin/gcn-entrypoint

WORKDIR /var/www/html

EXPOSE 9000

ENTRYPOINT ["/usr/local/bin/gcn-entrypoint"]
CMD ["php-fpm"]
