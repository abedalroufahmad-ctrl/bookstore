/// Live store API. Override with --dart-define=API_BASE_URL=...
const String productionApiBaseUrl =
    'https://bookstore.tabibsyria.com/index.php/api/v1';

/// API base URL for native platforms.
///
///   flutter run
///     uses [productionApiBaseUrl]
///
/// Local API (HTTP is only allowed in debug builds):
///   flutter run --dart-define=API_HOST=10.0.2.2     # Android emulator
///   flutter run --dart-define=API_HOST=localhost    # desktop / iOS simulator
///   flutter run --dart-define=API_HOST=192.168.x.x  # phone on the same Wi‑Fi
String getApiBaseUrl() {
  if (_apiBaseUrl.isNotEmpty) {
    return _apiBaseUrl;
  }
  if (_apiHost.isEmpty) {
    return productionApiBaseUrl;
  }
  return '$_apiScheme://$_apiHost:$_apiPort/api/v1';
}

const String _apiBaseUrl = String.fromEnvironment('API_BASE_URL');
const String _apiHost = String.fromEnvironment('API_HOST');
const String _apiScheme = String.fromEnvironment('API_SCHEME', defaultValue: 'http');
const String _apiPort = String.fromEnvironment('API_PORT', defaultValue: '8000');
