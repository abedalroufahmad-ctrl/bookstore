// API base URL. Defaults to https://bookstore.tabibsyria.com/index.php/api/v1.
// Pass --dart-define=API_HOST=... to use a local API instead.
import 'config_stub.dart' if (dart.library.io) 'config_io.dart' as config;

String get apiBaseUrl => config.getApiBaseUrl();
