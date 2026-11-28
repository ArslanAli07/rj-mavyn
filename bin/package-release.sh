#!/usr/bin/env bash
# Build upload archives for shared hosting (Hostinger). Run from anywhere on your machine:
#   bin/package-release.sh            -> ../mavyn-release.zip  (code, every deploy)
#   bin/package-release.sh --media    -> also ../mavyn-media.zip (public/images + uploaded media, first deploy only)
#
# Symlinks (vendor/* -> packages, themes, plugins) are stored as links (-y), so after unzipping on the server
# theme and plugin changes are live without copying folders into vendor/.
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
OUT="$(dirname "$ROOT")"
cd "$ROOT"

echo "Building theme assets..."
(cd themes/rjleather-theme && npm run build >/dev/null)
npm run build >/dev/null

rm -f "$OUT/mavyn-release.zip"
zip -qry "$OUT/mavyn-release.zip" \
    app bin bootstrap config database packages plugins/mavyn.stripe plugins/mavyn.currency-changer \
    public resources routes themes/default themes/rjleather-theme vendor \
    artisan composer.json composer.lock \
    -x 'themes/*/node_modules/*' 'public/images/*' 'public/storage' 'public/hot' \
       'public/robots.txt' 'public/sitemap.xml' \
       'bootstrap/cache/*.php' 'bootstrap/cache/*.json' \
       'database/*.sqlite*' 'database/*.bak' 'vendor/mavyn/home-delivery' '*.DS_Store' '*/.git/*'
echo "Created $OUT/mavyn-release.zip ($(du -h "$OUT/mavyn-release.zip" | cut -f1))"

if [[ "${1:-}" == "--media" ]]; then
    rm -f "$OUT/mavyn-media.zip"
    zip -qry "$OUT/mavyn-media.zip" public/images storage/app/public -x '*.DS_Store' 'storage/app/public/browser-fixtures/*'
    echo "Created $OUT/mavyn-media.zip ($(du -h "$OUT/mavyn-media.zip" | cut -f1))"
fi
