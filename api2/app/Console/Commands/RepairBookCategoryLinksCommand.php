<?php

namespace App\Console\Commands;

use App\Infrastructure\Catalog\BookCategoryCorrectionResolver;
use App\Infrastructure\Catalog\LegacyBookCategorySqlReader;
use App\Infrastructure\Catalog\LegacyCategorySqlReader;
use App\Infrastructure\Services\CachedCatalogService;
use App\Models\Book;
use App\Models\Category;
use App\Support\CategorySchedule;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Re-assign books.category_id after category rows were recreated (new ids, same Dewey codes).
 */
class RepairBookCategoryLinksCommand extends Command
{
    protected $signature = 'books:repair-category-links
                            {--dry-run : Report only}
                            {--orphans-only : Only fix books whose category_id is missing}';

    protected $description = 'Point each book at the current category row for its Dewey code (legacy export + rules)';

    public function handle(
        CachedCatalogService $catalogService,
        LegacyBookCategorySqlReader $bookReader,
        LegacyCategorySqlReader $categoryReader,
        BookCategoryCorrectionResolver $resolver,
    ): int {
        $dryRun = (bool) $this->option('dry-run');
        $orphansOnly = (bool) $this->option('orphans-only');

        $config = require database_path('data/book_category_corrections.php');
        $sqlPath = database_path($config['legacy_mongodb_sql'] ?? 'mongodb_data.sql');

        $legacyBookToCategory = $bookReader->bookIdToLegacyCategoryId($sqlPath);
        $legacyCategoryDewey = $categoryReader->categoryIdToDeweyCode($sqlPath);
        $idToDewey = $config['legacy_mongo_category_id_to_dewey'] ?? [];
        $codeToDewey = $config['legacy_mongo_category_code_to_dewey'] ?? [];
        $titleRules = $config['title_rules'] ?? [];
        $scheduleCodes = CategorySchedule::deweyCodeSet();
        $rescan = array_fill_keys(array_keys($scheduleCodes), true);

        $deweyToCategoryId = Category::query()
            ->pluck('id', 'dewey_code')
            ->map(fn ($id) => (string) $id)
            ->all();
        $validCategoryIds = array_fill_keys(array_values($deweyToCategoryId), true);
        $categoryIdToDewey = Category::query()->pluck('dewey_code', 'id')->all();

        $fixed = 0;
        $orphans = 0;
        $pending = [];

        Book::query()
            ->select(['id', 'title', 'description', 'category_id'])
            ->orderBy('id')
            ->chunkById(500, function ($books) use (
                $orphansOnly,
                $legacyBookToCategory,
                $legacyCategoryDewey,
                $idToDewey,
                $codeToDewey,
                $resolver,
                $rescan,
                $titleRules,
                $scheduleCodes,
                $deweyToCategoryId,
                $validCategoryIds,
                $categoryIdToDewey,
                &$fixed,
                &$orphans,
                &$pending,
            ) {
                foreach ($books as $book) {
                    $categoryId = (string) $book->category_id;
                    $isOrphan = $categoryId === '' || ! isset($validCategoryIds[$categoryId]);

                    if ($orphansOnly && ! $isOrphan) {
                        continue;
                    }

                    if ($isOrphan) {
                        $orphans++;
                    }

                    $currentDewey = $categoryIdToDewey[$book->category_id] ?? null;

                    [$targetDewey] = $resolver->resolve(
                        $book,
                        $currentDewey,
                        $legacyBookToCategory,
                        $idToDewey,
                        $rescan,
                        $titleRules,
                    );

                    if ($targetDewey === null) {
                        $targetDewey = $this->fallbackDeweyFromLegacyCategory(
                            $book,
                            $legacyBookToCategory,
                            $legacyCategoryDewey,
                            $codeToDewey,
                            $scheduleCodes,
                        );
                    }

                    if ($targetDewey === null) {
                        continue;
                    }

                    $newId = $deweyToCategoryId[$targetDewey] ?? null;
                    if ($newId === null || $newId === $categoryId) {
                        continue;
                    }

                    $fixed++;
                    $pending[$newId][] = $book->id;
                }
            });

        if (! $dryRun && $pending !== []) {
            DB::transaction(function () use ($pending) {
                foreach ($pending as $categoryId => $bookIds) {
                    Book::query()->whereIn('id', $bookIds)->update(['category_id' => $categoryId]);
                }
            });
            $catalogService->forgetCatalogCache();
        }

        $this->info('Orphan / invalid category_id: '.$orphans);
        $this->info('Books relinked: '.$fixed.($dryRun ? ' (dry run)' : ''));

        return self::SUCCESS;
    }

    /**
     * @param  array<int, int>  $legacyBookToCategory
     * @param  array<int, string>  $legacyCategoryDewey
     * @param  array<string, string>  $codeToDewey
     * @param  array<string, true>  $scheduleCodes
     */
    private function fallbackDeweyFromLegacyCategory(
        Book $book,
        array $legacyBookToCategory,
        array $legacyCategoryDewey,
        array $codeToDewey,
        array $scheduleCodes,
    ): ?string {
        if (! isset($legacyBookToCategory[$book->id])) {
            return null;
        }

        $legacyCatId = $legacyBookToCategory[$book->id];
        $legacyCode = $legacyCategoryDewey[$legacyCatId] ?? null;
        if ($legacyCode === null) {
            return null;
        }

        if (isset($codeToDewey[$legacyCode])) {
            return $codeToDewey[$legacyCode];
        }

        if (isset($scheduleCodes[$legacyCode])) {
            return $legacyCode;
        }

        $digits = preg_replace('/\D/', '', $legacyCode) ?? '';
        if ($digits === '') {
            return null;
        }

        $n = (int) substr(str_pad($digits, 3, '0', STR_PAD_LEFT), 0, 3);
        $division = str_pad((string) ((int) floor($n / 10) * 10), 3, '0', STR_PAD_LEFT);
        if (isset($scheduleCodes[$division])) {
            return $division;
        }

        $main = str_pad((string) ((int) floor($n / 100) * 100), 3, '0', STR_PAD_LEFT);
        if (isset($scheduleCodes[$main])) {
            return $main;
        }

        return null;
    }
}