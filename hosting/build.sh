#!/usr/bin/env bash
# Builds website-instan-hosting-<version>.zip: the site ready to upload to ordinary PHP hosting
# (cPanel and the like), with vendor/, the built assets and fonts, setup.php and CARA-INSTAL.md.
# Needs git, PHP 8.4+, Composer, Node 22 and zip (or python3). Usage: hosting/build.sh [git ref, default HEAD]
set -euo pipefail

repo="$(cd "$(dirname "$0")/.." && pwd)"
ref="${1:-HEAD}"
version="$(git -C "$repo" describe --tags --always "$ref")"
work="$(mktemp -d)"
out="$repo/dist/website-instan-hosting-$version.zip"
trap 'rm -rf "$work"' EXIT

git -C "$repo" archive "$ref" | tar -x -C "$work"
cd "$work"

composer install --no-dev --prefer-dist --no-interaction --no-progress --optimize-autoloader --no-scripts
composer dump-autoload --optimize --no-dev
# Wayfinder and the font download boot the app, which needs a key; the build's own is thrown away.
cp .env.example .env && php artisan key:generate --force --no-interaction
npm ci --no-audit --no-fund
npm run build
php artisan compro:fonts

rm -rf node_modules tests .github docker Dockerfile .dockerignore phpunit.xml phpstan.neon pint.json \
    components.json tsconfig.json vite.config.ts package.json package-lock.json pnpm-workspace.yaml .npmrc \
    .editorconfig .gitattributes .env public/storage storage/logs/*.log bootstrap/cache/*.php
cp hosting/env.hosting .env.example
cp hosting/env.hosting .env
cp hosting/htaccess-root .htaccess
cp hosting/setup.php public/setup.php
cp hosting/CARA-INSTAL.md CARA-INSTAL.md
rm -rf hosting

mkdir -p "$repo/dist"
rm -f "$out"
if command -v zip >/dev/null; then
    zip -qr "$out" . -x '*.DS_Store'
else
    python3 -c 'import shutil, sys; shutil.make_archive(sys.argv[1][:-4], "zip", ".")' "$out"
fi
echo "$out"
