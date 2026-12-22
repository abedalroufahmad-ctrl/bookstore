<?php

/**
 * Copy the MySQL bookstore (api2) into MongoDB (api).
 *
 * Integer primary keys become ObjectIds. Foreign keys stored as strings or
 * inside JSON are rewritten to those ObjectIds. Existing copies of these
 * collections in the target database are replaced.
 *
 * Usage: php scripts/import-mysql-to-mongodb.php
 */

require __DIR__.'/../api/vendor/autoload.php';

use MongoDB\BSON\ObjectId;
use MongoDB\BSON\UTCDateTime;
use MongoDB\Client;

$mysqlEnv = loadEnv(__DIR__.'/../api2/.env');
$mongoEnv = loadEnv(__DIR__.'/../api/.env');

$pdo = new PDO(
    sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        $mysqlEnv['DB_HOST'] ?? '127.0.0.1',
        $mysqlEnv['DB_PORT'] ?? '3306',
        $mysqlEnv['DB_DATABASE'] ?? 'book_store'
    ),
    $mysqlEnv['DB_USERNAME'] ?? 'root',
    $mysqlEnv['DB_PASSWORD'] ?? '',
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
);

$client = new Client($mongoEnv['MONGODB_URI'] ?? 'mongodb://localhost:27017');
$mongo = $client->selectDatabase($mongoEnv['MONGODB_DATABASE'] ?? 'book_store');

$jsonColumns = [
    'customers' => ['payment_info'],
    'publishers' => ['settings', 'commission_balances'],
    'warehouses' => ['location', 'payment_methods', 'shipping_options'],
    'employees' => ['warehouse_ids'],
    'books' => ['author_ids', 'prices', 'publisher_ids'],
    'carts' => ['items'],
    'orders' => ['items', 'shipping_address', 'payment_info'],
    'countries' => ['translations'],
    'cities' => ['translations'],
    'advertisements' => ['bullets', 'bullets_en'],
];

$intColumns = [
    'books' => ['pages', 'publish_year', 'edition_number', 'stock_quantity'],
    'advertisements' => ['sort_order'],
    'orders' => ['stripe_checkout_session_expires_at'],
];

$boolColumns = [
    'books' => ['has_cover', 'is_visible', 'is_sold'],
    'orders' => ['is_direct_sale', 'stock_reserved'],
    'currencies' => ['isActive', 'isDefault'],
    'advertisements' => ['is_active'],
];

$idKeys = [
    'book_id' => 'books',
    'author_id' => 'authors',
    'author_ids' => 'authors',
    'publisher_id' => 'publishers',
    'publisher_ids' => 'publishers',
    'warehouse_id' => 'warehouses',
    'warehouse_ids' => 'warehouses',
    'customer_id' => 'customers',
    'employee_id' => 'employees',
    'category_id' => 'categories',
    'order_id' => 'orders',
    'country_id' => 'countries',
    'countryId' => 'countries',
    'manager_id' => 'employees',
    'parent_id' => 'categories',
    'user_id' => 'customers',
    'created_by' => 'employees',
];

$tables = [
    'customers',
    'publishers',
    'warehouses',
    'employees',
    'authors',
    'categories',
    'books',
    'carts',
    'orders',
    'payments',
    'publisher_commission_entries',
    'settings',
    'countries',
    'cities',
    'currencies',
    'advertisements',
];

$rows = [];
foreach ($tables as $table) {
    if (! tableExists($pdo, $table)) {
        $rows[$table] = [];
        continue;
    }
    $rows[$table] = $pdo->query('SELECT * FROM `'.$table.'` ORDER BY id')->fetchAll();
}

$authorLinks = tableExists($pdo, 'author_book')
    ? $pdo->query('SELECT author_id, book_id FROM author_book')->fetchAll()
    : [];
$publisherLinks = tableExists($pdo, 'book_publisher')
    ? $pdo->query('SELECT publisher_id, book_id FROM book_publisher')->fetchAll()
    : [];

$maps = [];
foreach ($tables as $table) {
    $maps[$table] = [];
    foreach ($rows[$table] as $row) {
        if (! isset($row['id'])) {
            continue;
        }
        $maps[$table][(string) $row['id']] = new ObjectId();
    }
}

foreach ($authorLinks as $link) {
    $bookId = (string) $link['book_id'];
    foreach ($rows['books'] as &$book) {
        if ((string) $book['id'] !== $bookId) {
            continue;
        }
        $ids = decodeJson($book['author_ids'] ?? null);
        $ids = is_array($ids) ? $ids : [];
        $ids[] = (string) $link['author_id'];
        $book['author_ids'] = array_values(array_unique(array_map('strval', $ids)));
        break;
    }
    unset($book);
}

foreach ($publisherLinks as $link) {
    $bookId = (string) $link['book_id'];
    foreach ($rows['books'] as &$book) {
        if ((string) $book['id'] !== $bookId) {
            continue;
        }
        $ids = decodeJson($book['publisher_ids'] ?? null);
        $ids = is_array($ids) ? $ids : [];
        $ids[] = (string) $link['publisher_id'];
        $book['publisher_ids'] = array_values(array_unique(array_map('strval', $ids)));
        break;
    }
    unset($book);
}

$counts = [];
foreach ($tables as $table) {
    $docs = [];
    foreach ($rows[$table] as $row) {
        $docs[] = toDocument($table, $row, $maps, $jsonColumns, $boolColumns, $intColumns, $idKeys);
    }
    $mongo->dropCollection($table);
    if ($docs !== []) {
        foreach (array_chunk($docs, 500) as $chunk) {
            $mongo->selectCollection($table)->insertMany($chunk);
        }
    }
    $counts[$table] = count($docs);
}

echo "Imported MySQL {$mysqlEnv['DB_DATABASE']} into MongoDB {$mongoEnv['MONGODB_DATABASE']}\n";
foreach ($counts as $table => $count) {
    echo str_pad($table, 32), $count, "\n";
}

function toDocument(string $table, array $row, array $maps, array $jsonColumns, array $boolColumns, array $intColumns, array $idKeys): array
{
    $doc = [];
    if (isset($row['id'], $maps[$table][(string) $row['id']])) {
        $doc['_id'] = $maps[$table][(string) $row['id']];
    }
    unset($row['id']);

    foreach ($row as $key => $value) {
        if (in_array($key, $jsonColumns[$table] ?? [], true)) {
            $value = decodeJson($value);
        }
        if (in_array($key, $boolColumns[$table] ?? [], true)) {
            $value = $value === null ? null : (bool) $value;
        }
        if (in_array($key, $intColumns[$table] ?? [], true)) {
            $value = $value === null || $value === '' ? null : (int) $value;
        }
        if ($key === 'value' && $table === 'settings') {
            $value = decodeJson($value) ?? $value;
        }
        if (isset($idKeys[$key])) {
            $value = remapIds($value, $maps[$idKeys[$key]] ?? []);
        } elseif (is_array($value)) {
            $value = remapTree($value, $maps, $idKeys);
        }
        if (in_array($key, ['created_at', 'updated_at'], true)) {
            $value = toUtc($value);
        }
        if (is_string($value) && is_numeric($value) && ! isset($idKeys[$key]) && ! in_array($key, ['phone', 'postal_code', 'isbn', 'code', 'subject_number', 'dewey_code', 'currency', 'currency_code', 'countryCode'], true)) {
            if (str_contains($value, '.') || in_array($key, ['price', 'weight', 'total', 'books_subtotal', 'shipping_fee', 'discount_percent', 'commission_owed', 'commission_accrued_total', 'commission_paid_total', 'amount', 'exchangeRate', 'platform_commission_percent', 'platform_commission_amount', 'publisher_payout_amount'], true)) {
                $value = (float) $value;
            }
        }
        $doc[$key] = $value;
    }

    return $doc;
}

function remapIds(mixed $value, array $map): mixed
{
    if (is_array($value)) {
        $out = [];
        foreach ($value as $item) {
            $mapped = remapIds($item, $map);
            if ($mapped !== null && $mapped !== '') {
                $out[] = $mapped;
            }
        }

        return array_values(array_unique($out));
    }
    if ($value === null || $value === '') {
        return null;
    }
    $key = (string) $value;

    return isset($map[$key]) ? (string) $map[$key] : $key;
}

function remapTree(array $value, array $maps, array $idKeys): array
{
    $out = [];
    foreach ($value as $key => $item) {
        if (is_string($key) && isset($idKeys[$key])) {
            $out[$key] = remapIds($item, $maps[$idKeys[$key]] ?? []);
            continue;
        }
        $out[$key] = is_array($item) ? remapTree($item, $maps, $idKeys) : $item;
    }

    return $out;
}

function decodeJson(mixed $value): mixed
{
    if (! is_string($value)) {
        return $value;
    }
    $trim = trim($value);
    if ($trim === '' || ($trim[0] !== '{' && $trim[0] !== '[' && $trim !== 'null')) {
        return $value;
    }
    $decoded = json_decode($value, true);

    return json_last_error() === JSON_ERROR_NONE ? $decoded : $value;
}

function toUtc(mixed $value): mixed
{
    if ($value === null || $value === '') {
        return null;
    }
    try {
        $date = new DateTimeImmutable((string) $value, new DateTimeZone('UTC'));
    } catch (Exception) {
        return $value;
    }

    return new UTCDateTime((int) $date->format('Uv'));
}

function tableExists(PDO $pdo, string $table): bool
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?');
    $stmt->execute([$table]);

    return (int) $stmt->fetchColumn() > 0;
}

function loadEnv(string $path): array
{
    $vars = [];
    foreach (file($path, FILE_IGNORE_NEW_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || ! str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        $value = trim($value);
        if ((str_starts_with($value, '"') && str_ends_with($value, '"')) || (str_starts_with($value, "'") && str_ends_with($value, "'"))) {
            $value = substr($value, 1, -1);
        }
        $vars[trim($key)] = $value;
    }

    return $vars;
}
