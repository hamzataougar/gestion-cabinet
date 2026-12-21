FROM php:8.4-fpm

ARG UID=1000
ARG GID=1000

RUN apt-get update && apt-get install -y --no-install-recommends \
        git unzip libicu-dev libzip-dev libpng-dev libjpeg62-turbo-dev libfreetype6-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) pdo_mysql intl zip bcmath gd pcntl opcache \
    && pecl install redis && docker-php-ext-enable redis \
    # Base des fuseaux horaires à jour (le Maroc est passé à UTC+0 le 20 septembre 2026) : celle livrée avec PHP peut dater.
    && pecl install timezonedb && docker-php-ext-enable timezonedb \
    && apt-get clean && rm -rf /var/lib/apt/lists/* /tmp/pear

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY php.ini /usr/local/etc/php/conf.d/tabib.ini

# Même UID que l'utilisateur de la machine : les fichiers créés restent modifiables hors du conteneur.
RUN groupmod -o -g ${GID} www-data && usermod -o -u ${UID} -g ${GID} www-data \
    && mkdir -p /var/www/.composer && chown -R www-data:www-data /var/www

WORKDIR /var/www/api
USER www-data
