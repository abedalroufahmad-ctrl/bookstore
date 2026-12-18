<?php

namespace App\Infrastructure\Catalog;

use App\Models\Book;
use App\Support\CategorySchedule;

/**
 * Resolves a book's target Dewey code from legacy Mongo category ids/codes + correction rules.
 */
final class BookCategoryTargetDewey
{
    public function __construct(
        private readonly BookCategoryCorrectionResolver $resolver,
    ) {}

    /**
     * @param  array<int, int>  $legacyBookToCategoryInt
     * @param  array<int, string>  $legacyCategoryIntToDewey
     * @param  array<int, string>  $legacyCategoryIdToTargetDewey
     * @param  array<string, string>  $legacyCategoryCodeToDewey
     * @param  list<array{target: string, any: list<string>, unless?: list<string>}>  $titleRules
     */
    public function resolve(
        Book $book,
        ?int $legacyCategoryInt,
        array $legacyBookToCategoryInt,
        array $legacyCategoryIntToDewey,
        array $legacyCategoryIdToTargetDewey,
        array $legacyCategoryCodeToDewey,
        array $titleRules,
    ): ?string {
        $scheduleCodes = CategorySchedule::deweyCodeSet();
        $rescan = array_fill_keys(array_keys($scheduleCodes), true);

        [$targetDewey] = $this->resolver->resolve(
            $book,
            null,
            $legacyBookToCategoryInt,
            $legacyCategoryIdToTargetDewey,
            $rescan,
            $titleRules,
        );

        if ($targetDewey !== null) {
            return $targetDewey;
        }

        if ($legacyCategoryInt === null) {
            return '000';
        }

        if (isset($legacyCategoryIdToTargetDewey[$legacyCategoryInt])) {
            return $legacyCategoryIdToTargetDewey[$legacyCategoryInt];
        }

        $legacyCode = $legacyCategoryIntToDewey[$legacyCategoryInt] ?? null;
        if ($legacyCode !== null && isset($legacyCategoryCodeToDewey[$legacyCode])) {
            return $legacyCategoryCodeToDewey[$legacyCode];
        }

        if ($legacyCode !== null && isset($scheduleCodes[$legacyCode])) {
            return $legacyCode;
        }

        if ($legacyCode !== null) {
            $digits = preg_replace('/\D/', '', $legacyCode) ?? '';
            if ($digits !== '') {
                $n = (int) substr(str_pad($digits, 3, '0', STR_PAD_LEFT), 0, 3);
                $division = str_pad((string) ((int) floor($n / 10) * 10), 3, '0', STR_PAD_LEFT);
                if (isset($scheduleCodes[$division])) {
                    return $division;
                }
                $main = str_pad((string) ((int) floor($n / 100) * 100), 3, '0', STR_PAD_LEFT);
                if (isset($scheduleCodes[$main])) {
                    return $main;
                }
            }
        }

        return '000';
    }
}