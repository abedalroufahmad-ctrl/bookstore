<?php

namespace App\Infrastructure\Catalog;

use App\Models\Book;

/**
 * Decides target Dewey code from legacy export + keyword rules (config in database/data).
 */
final class BookCategoryCorrectionResolver
{
    private const SPECIFIC_ISLAMIC = ['291', '292', '293', '294', '295', '296', '297', '298'];

    /**
     * @param  array<int, int>  $legacyBookCategoryIds
     * @param  array<int, string>  $legacyCategoryIdToDewey
     * @param  array<string, true>  $rescanDeweyCodes
     * @param  list<array{target: string, any: list<string>, unless?: list<string>}>  $titleRules
     * @return array{0: ?string, 1: ?string} [dewey, source legacy_sql|title_rules]
     */
    public function resolve(
        Book $book,
        ?string $currentDewey,
        array $legacyBookCategoryIds,
        array $legacyCategoryIdToDewey,
        array $rescanDeweyCodes,
        array $titleRules,
    ): array {
        $legacyTarget = null;
        if (isset($legacyBookCategoryIds[$book->id])) {
            $legacyCatId = $legacyBookCategoryIds[$book->id];
            $legacyTarget = $legacyCategoryIdToDewey[$legacyCatId] ?? null;
        }

        $shouldScan = $currentDewey === null
            || isset($rescanDeweyCodes[$currentDewey])
            || $legacyTarget === '299';
        $ruleTarget = ($shouldScan || $legacyTarget !== null)
            ? $this->matchTitleRules($book, $titleRules)
            : null;

        if ($ruleTarget !== null && in_array($ruleTarget, self::SPECIFIC_ISLAMIC, true)) {
            $preferRule = $legacyTarget === null
                || $legacyTarget === '299'
                || ($currentDewey !== null && isset($rescanDeweyCodes[$currentDewey]))
                || ($legacyTarget !== $ruleTarget && in_array($legacyTarget, self::SPECIFIC_ISLAMIC, true));
            if ($preferRule) {
                return [$ruleTarget, 'title_rules'];
            }
        }

        if ($legacyTarget !== null) {
            return [$legacyTarget, 'legacy_sql'];
        }

        if ($ruleTarget !== null && $currentDewey !== null && isset($rescanDeweyCodes[$currentDewey])) {
            return [$ruleTarget, 'title_rules'];
        }

        return [null, null];
    }

    /**
     * @param  list<array{target: string, any: list<string>, unless?: list<string>}>  $rules
     */
    private function matchTitleRules(Book $book, array $rules): ?string
    {
        $haystack = mb_strtolower(
            ($book->title ?? '').' '.($book->description ?? ''),
            'UTF-8'
        );

        foreach ($rules as $rule) {
            foreach ($rule['unless'] ?? [] as $exclude) {
                if ($exclude !== '' && str_contains($haystack, mb_strtolower($exclude, 'UTF-8'))) {
                    continue 2;
                }
            }

            foreach ($rule['any'] as $needle) {
                if ($needle !== '' && str_contains($haystack, mb_strtolower($needle, 'UTF-8'))) {
                    return $rule['target'];
                }
            }
        }

        return null;
    }
}