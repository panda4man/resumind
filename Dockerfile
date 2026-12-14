# Pinned to the exact patched tag (CVE-2026-109618/109619): the deploy builds with 'up --build' (no --pull), so a floating tag reuses a stale cached base. Bump deliberately.
FROM php:8.4.28-fpm

# Install system dependencies + Node.js 24
RUN apt-get update && apt-get install -y \
    zip unzip curl libzip-dev libpng-dev libonig-dev libxml2-dev libcurl4-openssl-dev \
    libicu-dev git supervisor nginx ca-certificates gnupg \
    && curl -fsSL https://deb.nodesource.com/setup_24.x | bash - \
    && apt-get install -y nodejs \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# Install PHP extensions
RUN docker-php-ext-install pdo pdo_mysql mbstring zip exif pcntl bcmath gd intl opcache

# Install phpredis
RUN pecl install redis && docker-php-ext-enable redis

# Install Composer
# Pinned to the version the Unraid image ran (2.11.3, 2026-12-14). Bump deliberately.
COPY --from=composer:2.11.3 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www

# Copy only dependency manifests — cache composer layer until lock changes
COPY composer.json composer.lock ./
RUN composer install --optimize-autoloader --no-dev --no-interaction --no-scripts

# Copy only JS manifests — cache npm layer until lock changes
COPY package.json package-lock.json ./
RUN npm ci

# Copy full source and finalize build
COPY . /var/www
RUN npm run build && rm -rf node_modules
RUN composer run-script post-autoload-dump || true

# Configure Git safe directory
RUN git config --global --add safe.directory /var/www

# Set permissions
RUN mkdir -p /var/www/storage/logs /var/www/storage/framework/cache /var/www/storage/framework/sessions /var/www/storage/framework/views /var/www/bootstrap/cache \
    && chown -R www-data:www-data /var/www \
    && chmod -R 755 /var/www/storage /var/www/bootstrap/cache

# Remove default nginx config
RUN rm -f /etc/nginx/conf.d/default.conf /etc/nginx/sites-enabled/default

# Copy config files
COPY ./docker/nginx/default.conf /etc/nginx/conf.d/default.conf
COPY ./docker/supervisor/supervisord.conf /etc/supervisor/supervisord.conf

# Copy and enable entrypoint
COPY ./docker/entrypoint.sh /entrypoint.sh
RUN chmod +x /entrypoint.sh

# Force PHP-FPM to listen on TCP
RUN echo "listen = 127.0.0.1:9000" >> /usr/local/etc/php-fpm.d/zz-docker.conf

# Explicit pool size (ondemand, max_children 4); see the file for why
COPY ./docker/php-fpm/zz-pool.conf /usr/local/etc/php-fpm.d/zz-pool.conf

EXPOSE 80

ENTRYPOINT ["/entrypoint.sh"]
