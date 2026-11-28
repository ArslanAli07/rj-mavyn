#!/usr/bin/env bash
# Run on the server after unzipping a release into the app folder:
#   bash ~/domains/YOUR-DOMAIN/mavyn/bin/server-deploy.sh
set -euo pipefail
umask 022

APP="$(cd "$(dirname "$0")/.." && pwd)"
cd "$APP"
PHP="${PHP:-php}"

$PHP -r 'exit(PHP_VERSION_ID >= 80401 ? 0 : 1);' || { echo "PHP 8.4+ required (hPanel > Advanced > PHP Configuration)"; exit 1; }
[ -f .env ] || { echo "Missing $APP/.env - create it first (see docs/HOSTINGER_DEPLOY.md)"; exit 1; }

$PHP artisan down --retry=30 >/dev/null 2>&1 || true
trap 'echo; echo "DEPLOY FAILED - the site is still in maintenance mode. Fix the error above, rerun this script, or run: php artisan up"' ERR

mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views \
         storage/logs storage/app/public storage/app/private bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache

# Package/theme/plugin registries are generated per server; the app cannot boot until the catalog exists.
rm -f bootstrap/cache/config.php bootstrap/cache/routes-*.php bootstrap/cache/events.php
$PHP artisan platform:extensions:build
$PHP artisan package:discover
$PHP artisan optimize:clear
$PHP artisan platform:themes:assets
$PHP artisan migrate --force
$PHP artisan platform:extensions:validate

# Uploaded images: public_html/storage -> storage/app/public
PUBLIC_DIR="$(dirname "$APP")/public_html"
if [ -d "$PUBLIC_DIR" ] && [ ! -L "$PUBLIC_DIR" ] && [ ! -e "$PUBLIC_DIR/storage" ]; then
    ln -s "$APP/storage/app/public" "$PUBLIC_DIR/storage"
fi
[ -e public/storage ] || ln -s "$APP/storage/app/public" public/storage

$PHP artisan config:cache
$PHP artisan route:cache
$PHP artisan view:cache
$PHP artisan event:cache
$PHP artisan sitemap:generate || echo "WARNING: sitemap not generated (check APP_URL in .env)"
$PHP artisan queue:restart >/dev/null 2>&1 || true

$PHP artisan up
echo "Deployed. Check: $($PHP artisan tinker --execute='echo config("app.url");' 2>/dev/null)"
