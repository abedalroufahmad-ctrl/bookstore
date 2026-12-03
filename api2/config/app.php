<?php

use Illuminate\Support\Facades\Facade;

return [
    'name' => env('APP_NAME', 'Book Store API'),
    'env' => env('APP_ENV', 'production'),
    'debug' => (bool) env('APP_DEBUG', false),
    /** When set, send header X-Diagnostic with this value to include exception details on 5xx API responses. */
    'diagnostic_token' => env('DIAGNOSTIC_TOKEN'),
    'url' => env('APP_URL', 'https://bookstore.tabibsyria.com/'),
    'timezone' => env('APP_TIMEZONE', 'UTC'),
    'locale' => env('APP_LOCALE', 'en'),
    'fallback_locale' => env('APP_FALLBACK_LOCALE', 'en'),
    'faker_locale' => env('APP_FAKER_LOCALE', 'en_US'),
    'cipher' => 'AES-256-CBC',
    'key' => env('APP_KEY'),
    'previous_keys' => [
        ...array_filter(
            explode(',', env('APP_PREVIOUS_KEYS', ''))
        ),
    ],
    'maintenance' => [
        'driver' => env('APP_MAINTENANCE_DRIVER', 'file'),
    ],
    'aliases' => Facade::defaultAliases()->merge([])->toArray(),
];
