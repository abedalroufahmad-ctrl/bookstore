<?php

namespace App\Console\Commands;

use App\Infrastructure\Catalog\BookCategoryCorrectionResolver;
use App\Infrastructure\Catalog\LegacyBookCategorySqlReader;
use App\Infrastructure\Services\CachedCatalogService;
use App\Models\Book;
use App\Models\Category;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

class ApplyBookCategoryCorrectionsCommand extends Command
{
    protected $signature = 'books:apply-category-corrections
                            {--dry-run : Report counts without updating}
                            {--skip-legacy-sql : Do not use mongodb_data.sql book rows}
                            {--force-dewey-titles : Refresh standard Dewey titles (fixes 340 law label)}
                            {--skip-seed : Do not run categories:seed-islamic / seed-dewey}';

    protected $description = 'Seed Islamic categories and re-link books using database/data/book_category_corrections.php';

    public function handle(
        CachedCatalogService $catalogService,
        LegacyBookCategorySqlReader $legacyReader,
        BookCategoryCorrectionResolver $resolver,
    ): int {
        $dryRun = (bool) $this->option('dry-run');
        $config = require database_path('data/book_category_corrections.php');

        if (! $this->option('skip-seed')) {
            Artisan::call('categories:seed-islamic', ['--force' => $this->option('force-dewey-titles')]);
            if ($this->option('force-dewey-titles')) {
                Artisan::call('categories:seed-dewey', ['--force' => true]);
            }
        }

        $deweyToCategoryId = Category::query()
            ->pluck('id', 'dewey_code')
            ->map(fn ($id) => (string) $id)
            ->all();
        $categoryIdToDewey = Category::query()->pluck('dewey_code', 'id')->all();

        $legacyByBookId = $this->option('skip-legacy-sql')
            ? []
            : $legacyReader->bookIdToLegacyCategoryId(database_path($config['legacy_mongodb_sql'] ?? 'mongodb_data.sql'));

        if ($legacyByBookId !== []) {
            $this->info('Legacy book rows loaded from SQL: '.count($legacyByBookId));
        }

        $idToDewey = $config['legacy_mongo_category_id_to_dewey'] ?? [];
        $rules = $config['title_rules'] ?? [];
        $rescan = array_fill_keys($config['rescan_dewey_codes'] ?? [], true);

        $fromLegacySql = 0;
        $fromRules = 0;
        $unchanged = 0;
        $pending = [];

        Book::query()
            ->select(['id', 'title', 'description', 'category_id'])
            ->orderBy('id')
            ->chunkById(500, function ($books) use (
                $resolver,
                $legacyByBookId,
                $idToDewey,
                $rules,
                $rescan,
                $deweyToCategoryId,
                $categoryIdToDewey,
                &$fromLegacySql,
                &$fromRules,
                &$unchanged,
                &$pending,
            ) {
                foreach ($books as $book) {
                    $currentDewey = isset($categoryIdToDewey[$book->category_id])
                        ? (string) $categoryIdToDewey[$book->category_id]
                        : null;

                    [$targetDewey, $source] = $resolver->resolve(
                        $book,
                        $currentDewey,
                        $legacyByBookId,
                        $idToDewey,
                        $rescan,
                        $rules,
                    );

                    if ($targetDewey === null || $targetDewey === $currentDewey) {
                        $unchanged++;

                        continue;
                    }

                    $newCategoryId = $deweyToCategoryId[$targetDewey] ?? null;
                    if ($newCategoryId === null) {
                        $this->warn("Missing category for Dewey {$targetDewey} (book {$book->id})");
                        $unchanged++;

                        continue;
                    }

                    if ($newCategoryId === (string) $book->category_id) {
                        $unchanged++;

                        continue;
                    }

                    if ($source === 'legacy_sql') {
                        $fromLegacySql++;
                    } else {
                        $fromRules++;
                    }

                    $pending[$newCategoryId][] = $book->id;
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

        $this->info("Updated from legacy SQL map: {$fromLegacySql}".($dryRun ? ' (dry run)' : ''));
        $this->info("Updated from title rules: {$fromRules}".($dryRun ? ' (dry run)' : ''));
        $this->info('Unchanged: '.$unchanged);

        return self::SUCCESS;
    }
}