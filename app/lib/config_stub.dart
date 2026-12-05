const String _apiBaseUrl = String.fromEnvironment(
  'API_BASE_URL',
  defaultValue: 'https://bookstore.tabibsyria.com/index.php/api/v1',
);

String getApiBaseUrl() => _apiBaseUrl;
