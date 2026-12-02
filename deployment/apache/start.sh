#!/bin/sh
set -eu

cp -a /release/public_html/. /var/www/html/
cp -a /release/warszawa-private /var/www/
chown -R www-data:www-data /var/www/warszawa-private
exec apache2-foreground
