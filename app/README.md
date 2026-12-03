# Bookstore App

Flutter client for the bookstore platform. It handles customer browsing and checkout (shopper currency via `CurrencyProvider` / `bookstore.currency`), PayPal and Stripe Checkout after the warehouse quote, guest access, and staff screens such as admin tools and direct-sales POS views, with a navy light/dark theme matching the web app.

**Project docs:** [project.md](../project.md)

```bash
flutter pub get
flutter run                                          # emulator / simulator (10.0.2.2 or localhost:8000)
flutter run --dart-define=API_HOST=192.168.x.x       # physical device on the same Wi‑Fi
flutter analyze
```

### Production API (`https://bookstore.tabibsyria.com`)

The live site serves JSON at **`/index.php/api/v1`** (plain `/api/v1` returns 404 until Apache rewrite is fixed). Pass the full base URL at build time:

```bash
# Android APK (install file)
flutter build apk --release \
  --dart-define=API_BASE_URL=https://bookstore.tabibsyria.com/index.php/api/v1

# Google Play (App Bundle)
flutter build appbundle --release \
  --dart-define=API_BASE_URL=https://bookstore.tabibsyria.com/index.php/api/v1

# iOS
flutter build ipa --release \
  --dart-define=API_BASE_URL=https://bookstore.tabibsyria.com/index.php/api/v1
```

Run against production on a device without rebuilding defaults:

```bash
flutter run --dart-define=API_BASE_URL=https://bookstore.tabibsyria.com/index.php/api/v1
```

Output: `build/app/outputs/flutter-apk/app-release.apk` (or the matching bundle under `build/app/outputs/`).

The API URL is resolved from `--dart-define` in `lib/config.dart` (platform defaults in `config_io.dart` and `config_stub.dart`). Other defines include `API_SCHEME` (`http` by default) and `API_PORT` (`8000` by default). Android release builds require HTTPS; cleartext HTTP is only allowed in debug builds. CI runs `dart analyze --fatal-infos`.
