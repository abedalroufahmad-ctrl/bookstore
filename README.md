# Bookstore

Monorepo for the bookstore platform: a Laravel 11 API in `api/`, a React 19 + Vite 7 web app in `web/`, and a Flutter client in `app/`.

**Documentation:** **[project.md](./project.md)** · **[AUTHENTICATION.md](./AUTHENTICATION.md)**

This project includes a public catalog, JWT-based customer/employee auth (customer `remember_me`), checkout-time stock reservation, warehouse quotes, PayPal after quote (web + Flutter), Stripe Checkout after quote (web), POS invoicing, publisher commission accounting, and multi-currency book pricing (shopper currency picker on web).

## Quick start

```bash
# API (requires a local MongoDB instance)
cd api
cp .env.example .env
composer install
php artisan key:generate
php artisan jwt:secret
php artisan migrate
php artisan storage:link
php artisan serve

# Web (another terminal)
cd web
npm install
npm run dev

# Flutter (another terminal)
cd app
flutter pub get
flutter run
```

- API: `http://localhost:8000/api/v1`
- Web: `http://localhost:5173` (Vite proxies `/api` → `:8000`)
- Flutter API URL: set at build time, for example `flutter run --dart-define=API_HOST=192.168.x.x` on a physical device or `--dart-define=API_BASE_URL=https://…/api/v1`; defaults to `10.0.2.2` on Android and `localhost` elsewhere.
- Tests: `cd api && php artisan test` (feature tests run against the `book_store_test` MongoDB database). Web: `npm run lint && npm run build`. Flutter: `flutter analyze`.

## cPanel production (api2 + React)

Templates live in **`deploy/cpanel/`** (Apache `.htaccess`, `index.php` API bootstrap, install notes). Build the upload bundle:

```bash
# First time: copy server .env to online/laravel/.env
./scripts/build-online-package.sh
```

Output: **`online/bookstore-cpanel.zip`** (`public_html/` + `laravel/`, no `.env`). See **`deploy/cpanel/INSTALL.txt`**.

### Push updates to production (SSH/rsync)

For **`https://bookstore.tabibsyria.com`**, copy **`deploy/cpanel/deploy.env.example`** → **`deploy/cpanel/deploy.env`** (SSH user, host, and remote `public_html` / `laravel` paths). Then:

```bash
chmod +x scripts/deploy-cpanel.sh

# Rebuild + upload storefront and API (keeps server .env and logs)
./scripts/deploy-cpanel.sh --build all

# After editing api2 only
./scripts/deploy-cpanel.sh file api2/app/Http/Controllers/Api/BookController.php
./scripts/deploy-cpanel.sh api

# Storefront only (rebuilds web into online/ first if you pass --build)
./scripts/deploy-cpanel.sh --build web

# Preview changes
./scripts/deploy-cpanel.sh --dry-run all
```

Without SSH, upload **`online/bookstore-cpanel.zip`** via cPanel File Manager: `./scripts/deploy-cpanel.sh zip` (after `deploy.env` is set).
