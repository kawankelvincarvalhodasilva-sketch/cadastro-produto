#!/usr/bin/env sh
set -e

php /var/www/html/bin/init-db.php
exec "$@"