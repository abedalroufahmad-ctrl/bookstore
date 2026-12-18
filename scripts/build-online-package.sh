#!/usr/bin/env bash
# Build cPanel bundle under online/ (gitignored). Preserves online/laravel/.env
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
API2="$ROOT/api2"
WEB="$ROOT/web"
CPANEL="$ROOT/deploy/cpanel"
ONLINE="$ROOT/online"
LARAVEL="$ONLINE/laravel"
PUBLIC="$ONLINE/public_html"
ZIP="$ONLINE/bookstore-cpanel.zip"

mkdir -p "$ONLINE" "$LARAVEL" "$PUBLIC"

echo "==> Sync api2 → online/laravel (keeping .env, vendor, storage)"
rsync -a --delete \
  --exclude '.env' \
  --exclude 'vendor/' \
  --exclude 'node_modules/' \
  --exclude 'storage/logs/' \
  --exclude 'storage/framework/cache/data/' \
  --exclude 'storage/framework/sessions/' \
  --exclude 'storage/framework/views/' \
  --exclude '.phpunit.result.cache' \
  --exclude 'd_ed25519' \
  --exclude 'd_ed25519.pub' \
  --exclude '*.pem' \
  --exclude 'abedkh' \
  --exclude 'abedkh.pub' \
  "$API2/" "$LARAVEL/"

mkdir -p \
  "$LARAVEL/storage/framework/cache/data" \
  "$LARAVEL/storage/framework/sessions" \
  "$LARAVEL/storage/framework/views" \
  "$LARAVEL/storage/logs" \
  "$LARAVEL/storage/app/public" \
  "$LARAVEL/bootstrap/cache"

if [[ ! -f "$LARAVEL/.env" ]]; then
  echo "==> Creating laravel/.env from .env.example (set APP_URL, DB_*, JWT on the server)"
  cp "$LARAVEL/.env.example" "$LARAVEL/.env"
fi

if [[ -d "$API2/vendor" ]]; then
  echo "==> Sync vendor from api2"
  rsync -a "$API2/vendor/" "$LARAVEL/vendor/"
else
  echo "==> Composer (production)"
  (cd "$LARAVEL" && composer install --no-dev --optimize-autoloader --no-interaction --ignore-platform-reqs)
fi

echo "==> Build web (production API path)"
(cd "$WEB" && VITE_API_URL=/index.php/api/v1 npm run build)

echo "==> Copy static site → online/public_html (keep index.php)"
# A storage symlink into laravel/ would let --delete remove the API tree.
if [[ -L "$PUBLIC/storage" ]]; then
  rm "$PUBLIC/storage"
fi
rsync -a --delete \
  --exclude 'index.php' \
  --exclude 'laravel-path.txt' \
  --exclude 'storage' \
  --exclude 'api' \
  "$WEB/dist/" "$PUBLIC/"
rm -rf "$PUBLIC/api"

echo "==> cPanel front controller + Apache rules"
cp "$CPANEL/public_html/index.php" "$PUBLIC/index.php"
cp "$CPANEL/public_html/.htaccess" "$PUBLIC/.htaccess"
cp "$CPANEL/public_html/robots.txt" "$PUBLIC/robots.txt"
cp "$CPANEL/public_html/laravel-path.txt.example" "$PUBLIC/laravel-path.txt.example"
cp "$CPANEL/INSTALL.txt" "$ONLINE/INSTALL.txt"
cp "$CPANEL/INSTALL.txt" "$LARAVEL/INSTALL.txt"
cp "$CPANEL/laravel.env.cpanel.example" "$LARAVEL/.env.cpanel.example"
cat > "$ONLINE/README.txt" <<'EOF'
Bookstore — cPanel upload package (MySQL / api2)

  public_html/   Files for the subdomain document root (not the account's main public_html)
  laravel/       API beside the subdomain folder (e.g. ~/laravel on the server)
  INSTALL.txt    Full deployment steps (not inside the zip)
  bookstore-cpanel.zip   Only public_html/ + laravel/ — extract in cPanel home

Rebuild: ./scripts/build-online-package.sh from the dev repo.
EOF

# Site /storage is served from Laravel's public disk (symlink on the server).
if [[ -e "$PUBLIC/storage" && ! -L "$PUBLIC/storage" ]]; then
  rm -rf "$PUBLIC/storage"
fi
ln -sfn ../laravel/storage/app/public "$PUBLIC/storage"

echo "==> Strip cached config from deploy bundle"
rm -f "$LARAVEL/bootstrap/cache/"*.php

echo "==> Zip package: only public_html/ and laravel/ (.env excluded)"
rm -f "$ZIP"
(
  cd "$ONLINE"
  zip -rq bookstore-cpanel.zip public_html laravel \
    -x 'laravel/.env' \
    -x 'laravel/storage/logs/*' \
    -x 'laravel/storage/framework/cache/data/*' \
    -x 'laravel/storage/framework/sessions/*' \
    -x 'laravel/storage/framework/views/*.php' \
    -x 'laravel/bootstrap/cache/*.php'
)

echo "Done: $ZIP ($(du -h "$ZIP" | cut -f1))"
echo "Upload zip to cPanel home, extract, deploy public_html + laravel."