#!/bin/bash
set -e

cd /var/www/html

# Ensure SQLite database exists
if [ ! -f database/database.sqlite ]; then
    mkdir -p database
    touch database/database.sqlite
fi

mkdir -p storage/framework/{sessions,views,cache} storage/logs storage/app/public bootstrap/cache

# Set permissions only on directories the application needs to write to.
# This avoids changing ownership of the entire source tree on the host.
# On bind mounts (local docker, rootless docker, NFS) chown can be denied.
# Don't abort in that case; fall back to world-writable so PHP-FPM can still write.
if ! chown -R www-data:www-data storage bootstrap/cache database 2>/dev/null; then
    echo "chown not permitted on bind mount; falling back to chmod a+rwX"
    chmod -R a+rwX storage bootstrap/cache database 2>/dev/null || true
else
    chmod -R 775 storage bootstrap/cache database 2>/dev/null || true
fi
touch database/database.sqlite 2>/dev/null || true

# Install dependencies if vendor is missing
if [ ! -d vendor ]; then
    composer install --no-interaction --prefer-dist --optimize-autoloader --no-security-blocking
fi

# Generate an app key only if there is none, neither in the environment nor in .env.
# (Checking only $APP_KEY regenerated the key on every start, because the key lives
# in .env rather than the environment. That invalidated every session and logged
# everyone out.)
if [ -z "$APP_KEY" ] && ! grep -qE '^APP_KEY=.+' .env 2>/dev/null; then
    php artisan key:generate --no-interaction 2>/dev/null || true
fi

# Run migrations
php artisan migrate --force --no-interaction

# Seed default admin user if no users exist
php artisan db:seed --force --no-interaction

# Start PHP-FPM in background
php-fpm -D

# Start Nginx in foreground
nginx -g "daemon off;"
