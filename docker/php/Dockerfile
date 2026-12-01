
FROM php:8.5.12-fpm

# 1. Dépendances système nécessaires aux extensions PHP
RUN apt-get update && apt-get install -y --no-install-recommends \
    git \
    curl \
    unzip \
    libicu-dev \
    libpq-dev \
    libzip-dev \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    && rm -rf /var/lib/apt/lists/*

# 2. Configuration de GD
RUN docker-php-ext-configure gd \
    --with-freetype \
    --with-jpeg

# 3. Installation des extensions PHP
# OPcache est déjà fourni avec l'image PHP officielle.
RUN docker-php-ext-install \
    pdo_pgsql \
    pgsql \
    intl \
    gd \
    zip \
    bcmath \
    pcntl

# 4. Installation de Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# 5. Répertoire de travail Laravel
WORKDIR /var/www/html

# 6. Configuration PHP de production
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

# 7. Configuration OPcache
RUN printf '%s\n' \
    'opcache.enable=1' \
    'opcache.memory_consumption=256' \
    'opcache.max_accelerated_files=20000' \
    'opcache.validate_timestamps=1' \
    'opcache.revalidate_freq=0' \
    > "$PHP_INI_DIR/conf.d/opcache-custom.ini"

# 8. Configuration PHP-FPM
EXPOSE 9000

CMD ["php-fpm"]
