FROM php:8.4-fpm


# Use MobinHost's Debian mirror (Tehran-based, reachable from Iranian networks)
RUN if [ -f /etc/apt/sources.list.d/debian.sources ]; then \
        sed -i 's|deb.debian.org|mirror.mobinhost.com|g; s|security.debian.org|mirror.mobinhost.com/debian-security|g' /etc/apt/sources.list.d/debian.sources; \
    else \
        sed -i 's|deb.debian.org|mirror.mobinhost.com|g; s|security.debian.org|mirror.mobinhost.com/debian-security|g' /etc/apt/sources.list; \
    fi

# RUN rm /etc/apt/sources.list.d/* 2>/dev/null || true \
#     && echo "deb http://mirror.arvancloud.ir/debian trixie main" > /etc/apt/sources.list \
#     && echo "deb http://mirror.arvancloud.ir/debian-security trixie-security main" >> /etc/apt/sources.list
# System dependencies

RUN apt-get update && apt-get install -y \
    git \
    curl \
    unzip \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
    libzip-dev \
    libsqlite3-dev \
    sqlite3 \
    && rm -rf /var/lib/apt/lists/*

# PHP extensions
RUN docker-php-ext-install \
    pdo \
    pdo_mysql \
    pdo_sqlite \
    mbstring \
    exif \
    pcntl \
    bcmath \
    gd \
    zip

# Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

RUN composer config -g repo.packagist composer https://mirror-composer.runflare.com


# Copy dependency manifests first for better layer caching
COPY composer.json composer.lock ./


RUN composer install --no-scripts --no-autoloader --no-interaction --prefer-dist

# Copy the rest of the application
COPY . .

RUN composer dump-autoload --optimize \
    && chown -R www-data:www-data /var/www/html \
    && chmod -R 775 storage bootstrap/cache

USER www-data

EXPOSE 9000

CMD ["php-fpm"]
