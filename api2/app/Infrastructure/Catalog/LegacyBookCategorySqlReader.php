<?php

namespace App\Infrastructure\Catalog;

/**
 * Reads original Mongo export book rows (book_id → legacy category_id).
 * Scans only lines between INSERT INTO `books` statements.
 */
final class LegacyBookCategorySqlReader
{
    private const ROW_PATTERN = "/^\((\d+), '((?:[^'\\\\]|\\\\.)*)', '(?:\[[^\]]*\]|[^']*)', '(\d+)'/";

    /**
     * @return array<int, int>
     */
    public function bookIdToLegacyCategoryId(string $path): array
    {
        if (! is_readable($path)) {
            return [];
        }

        $handle = fopen($path, 'rb');
        if ($handle === false) {
            return [];
        }

        $map = [];
        $inBooksInsert = false;

        try {
            while (($line = fgets($handle)) !== false) {
                if (str_starts_with($line, 'INSERT INTO `books`')) {
                    $inBooksInsert = true;

                    continue;
                }

                if ($inBooksInsert && str_starts_with($line, 'INSERT INTO `')) {
                    $inBooksInsert = false;
                }

                if (! $inBooksInsert) {
                    continue;
                }

                if (preg_match(self::ROW_PATTERN, $line, $match) === 1) {
                    $map[(int) $match[1]] = (int) $match[3];
                }
            }
        } finally {
            fclose($handle);
        }

        return $map;
    }
}