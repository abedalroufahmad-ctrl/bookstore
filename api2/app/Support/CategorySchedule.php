<?php

namespace App\Support;

/**
 * Canonical Dewey + bookstore extension codes backed by database/data/*.php.
 */
final class CategorySchedule
{
    /** @return list<string> */
    public static function deweyCodes(): array
    {
        $codes = [];

        $schedule = require database_path('data/dewey_classification_schedule.php');
        foreach ($schedule as $main) {
            $codes[] = $main['code'];
            foreach ($main['divisions'] as $division) {
                $codes[] = $division[0];
            }
        }

        $islamic = require database_path('data/islamic_sciences_categories.php');
        foreach ($islamic['categories'] as $row) {
            $codes[] = $row['dewey_code'];
        }

        return array_values(array_unique($codes));
    }

    /** @return array<string, true> */
    public static function deweyCodeSet(): array
    {
        return array_fill_keys(self::deweyCodes(), true);
    }
}