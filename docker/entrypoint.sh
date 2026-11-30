#!/bin/sh
set -eu
mkdir -p /var/lib/gamehub
php /var/www/html/bin/init-db.php
chown -R www-data:www-data /var/lib/gamehub
chmod 750 /var/lib/gamehub
find /var/lib/gamehub -type f -exec chmod 640 {} \;
exec docker-php-entrypoint "$@"
