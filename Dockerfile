FROM node:20 AS assets

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci

COPY vite.config.js ./
COPY resources ./resources

RUN npm run build

FROM php:8.2-apache

# Installation des dépendances système
RUN apt-get update && apt-get install -y \
    git \
    curl \
    libpng-dev \
    libonig-dev \
    libxml2-dev \
    libzip-dev \
    zip \
    unzip \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# Installation des extensions PHP requises par Laravel et MySQL/TiDB
RUN docker-php-ext-install pdo_mysql mbstring exif pcntl bcmath gd zip

# Activation du module rewrite d'Apache pour les routes Laravel
RUN a2enmod rewrite

# Configuration d'Apache pour pointer vers le dossier /public de Laravel
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf
RUN sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

# Récupération de Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Définition du dossier de travail
WORKDIR /var/www/html

# Copie de tous les fichiers du projet
COPY . .

# Installation des dépendances PHP (Composer)
RUN composer install --no-dev --optimize-autoloader --no-interaction

COPY docker/php-uploads.ini /usr/local/etc/php/conf.d/uploads.ini
RUN php -r 'foreach (["upload_max_filesize"=>"12M","post_max_size"=>"35M","max_file_uploads"=>"20"] as $k=>$v) { if (trim((string) ini_get($k)) !== $v) { fwrite(STDERR, "PHP ini $k = ".ini_get($k)." (attendu $v)\n"); exit(1); } }'

COPY --from=assets /app/public/build ./public/build

# Attribution des permissions à Apache sur storage et cache
RUN chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache \
    && chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

# Script de démarrage au lancement du conteneur
COPY start.sh /usr/local/bin/start.sh
RUN chmod +x /usr/local/bin/start.sh

EXPOSE 80
CMD ["/usr/local/bin/start.sh"]