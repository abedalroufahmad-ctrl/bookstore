<?php

// PHP 8.6 deprecates spl_object_hash(), which Laravel 11 still calls during boot.
error_reporting(E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED);

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// /index.php/api/v1/... reaches this file even when Apache rewrite rules are off.
$uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';
if (str_starts_with($uriPath, '/index.php')) {
    $rest = substr($uriPath, strlen('/index.php'));
    $rest = ($rest === '' || $rest === false) ? '/' : $rest;
    $query = $_SERVER['QUERY_STRING'] ?? '';
    $_SERVER['REQUEST_URI'] = $rest.($query !== '' ? '?'.$query : '');
}

$pathFile = __DIR__.'/laravel-path.txt';
$candidates = [];
if (is_file($pathFile)) {
    $configured = trim((string) file_get_contents($pathFile));
    if ($configured !== '') {
        $candidates[] = $configured;
    }
}
$candidates = array_merge($candidates, [
    __DIR__.'/laravel',
    dirname(__DIR__).'/laravel',
    dirname(__DIR__, 2).'/laravel',
    dirname(__DIR__, 3).'/laravel',
]);

$laravel = null;
foreach ($candidates as $candidate) {
    if (is_file($candidate.'/vendor/autoload.php')) {
        $laravel = $candidate;
        break;
    }
}
if ($laravel === null) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Laravel application folder was not found. Place it next to this site folder, one level above, or set laravel-path.txt.';
    exit;
}

if (file_exists($maintenance = $laravel.'/storage/framework/maintenance.php')) {
    require $maintenance;
}

require $laravel.'/vendor/autoload.php';

$app = require_once $laravel.'/bootstrap/app.php';

$kernel = $app->make(Kernel::class);

$response = $kernel->handle(
    $request = Request::capture()
)->send();

$kernel->terminate($request, $response);