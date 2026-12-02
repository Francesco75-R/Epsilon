#!/usr/bin/env bash
set -e

# Render fournit une variable $PORT dynamique (souvent 10000). On configure Apache dessus.
PORT=${PORT:-80}
sed -i "s/80/$PORT/g" /etc/apache2/ports.conf /etc/apache2/sites-available/000-default.conf

# Lien symbolique pour le stockage public (images d'annonces, etc.)
php artisan storage:link --force || true

# Optimisation des caches Laravel en production
php artisan config:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Lancement d'Apache au premier plan
apache2-foreground
