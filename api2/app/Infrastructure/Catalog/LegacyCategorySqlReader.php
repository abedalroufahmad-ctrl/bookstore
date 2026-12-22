<?php

namespace App\Infrastructure\Catalog;

/**
 * Legacy Mongo category rows from mongodb_data.sql (id → dewey_code).
 */
final class LegacyCategorySqlReader
{
    private const ROW_PATTERN = "/^\((\d+), '([^']*)', '([^']*)', '([^']*)',/";

    /**
     * @return array<int, string>
     */
    public function categoryIdToDeweyCode(string $path): array
    {
        if (! is_readable($path)) {
            return [];
        }

        $handle = fopen($path, 'rb');
        if ($handle === false) {
            return [];
        }

        $map = [];
        $inCategoriesInsert = false;

        try {
            while (($line = fgets($handle)) !== false) {
                if (str_starts_with($line, 'INSERT INTO `categories`')) {
                    $inCategoriesInsert = true;

                    continue;
                }

                if ($inCategoriesInsert && str_starts_with($line, 'INSERT INTO `')) {
                    $inCategoriesInsert = false;
                }

                if (! $inCategoriesInsert) {
                    continue;
                }

                if (preg_match(self::ROW_PATTERN, $line, $match) === 1) {
                    $map[(int) $match[1]] = $match[2];
                }
            }
        } finally {
            fclose($handle);
        }

        return $map;
    }
}