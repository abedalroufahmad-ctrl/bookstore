<?php

/**
 * One-off helper: read mongodb_data.sql and print legacy category_id counts.
 * Run: php database/scripts/build_legacy_book_targets.php
 */

$sqlPath = __DIR__.'/../mongodb_data.sql';
$sql = file_get_contents($sqlPath);

preg_match_all(
    "/^\((\d+), '((?:[^'\\\\]|\\\\.)*)', '(?:\[[^\]]*\]|[^']*)', '(\d+)'/m",
    $sql,
    $books,
    PREG_SET_ORDER
);

preg_match_all(
    "/^\((\d+), '([^']*)', '([^']*)', '([^']*)',/m",
    $sql,
    $cats,
    PREG_SET_ORDER
);

$codeById = [];
foreach ($cats as $c) {
    $id = (int) $c[1];
    if ($id <= 220) {
        $codeById[$id] = $c[2];
    }
}

$corrections = require __DIR__.'/../data/book_category_corrections.php';
$idMap = $corrections['legacy_mongo_category_id_to_dewey'] ?? [];

$counts = [];
foreach ($books as $b) {
    $legacyCatId = (int) $b[3];
    if (! isset($idMap[$legacyCatId])) {
        continue;
    }
    $target = $idMap[$legacyCatId];
    $counts[$target] = ($counts[$target] ?? 0) + 1;
}

echo 'Books with legacy islamic mapping: '.array_sum($counts).PHP_EOL;
print_r($counts);