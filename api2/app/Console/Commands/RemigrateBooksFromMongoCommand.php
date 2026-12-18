<?php

namespace App\Console\Commands;

use App\Infrastructure\Catalog\BookCategoryTargetDewey;
use App\Infrastructure\Catalog\MongoBooksStoreSnapshot;
use App\Infrastructure\Services\CachedCatalogService;
use App\Models\Book;
use App\Models\Category;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

class RemigrateBooksFromMongoCommand extends Command
{
    protected $signature = 'catalog:remigrate-books-from-mongodb
                            {--dry-run : Count actions without writing}
                            {--skip-truncate : Append/update instead of replacing the books table}
                            {--mongodb-uri= : Override MONGODB_URI}
                            {--mongodb-database= : Override MONGODB_DATABASE}';

    protected $description = 'Reload books from MongoDB with category_id pointing at current MySQL Dewey + Islamic categories';

    public function handle(
        BookCategoryTargetDewey $categoryTargetDewey,
        CachedCatalogService $catalogService,
    ): int {
        $this->bootstrapMongoAutoload();

        $dryRun = (bool) $this->option('dry-run');

        $this->info('Ensuring MySQL category schedule…');
        Artisan::call('categories:seed-dewey', ['--force' => true]);
        Artisan::call('categories:seed-islamic', ['--force' => true]);
        $this->line(trim(Artisan::output()));

        $deweyToCategoryId = Category::query()
            ->pluck('id', 'dewey_code')
            ->map(fn ($id) => (string) $id)
            ->all();

        if (! isset($deweyToCategoryId['000'])) {
            $this->error('Dewey categories missing in MySQL after seed.');

            return self::FAILURE;
        }

        $uri = $this->option('mongodb-uri') ?: env('MONGODB_URI', 'mongodb://localhost:27017');
        $database = $this->option('mongodb-database') ?: env('MONGODB_DATABASE', 'books_store');

        try {
            $snapshot = new MongoBooksStoreSnapshot((string) $uri, (string) $database);
            $snapshot->load();
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $config = require database_path('data/book_category_corrections.php');
        $legacyCategoryIdToDewey = $config['legacy_mongo_category_id_to_dewey'] ?? [];
        $legacyCategoryCodeToDewey = $config['legacy_mongo_category_code_to_dewey'] ?? [];
        $titleRules = $config['title_rules'] ?? [];
        $legacyCategoryIntToCode = $snapshot->legacyCategoryIntToDeweyCode();

        $bookRows = [];
        $pivotAuthors = [];
        $pivotPublishers = [];
        $unresolved = 0;

        foreach ($snapshot->books() as $doc) {
            $oid = (string) ($doc['_id'] ?? '');
            $bookIntId = $snapshot->bookIdMap()[$oid] ?? null;
            if ($bookIntId === null) {
                continue;
            }

            $legacyCatInt = $snapshot->refCategoryInt($doc['category_id'] ?? null);
            $legacyBookToCategory = $legacyCatInt !== null ? [$bookIntId => $legacyCatInt] : [];

            $bookModel = new Book;
            $bookModel->id = $bookIntId;
            $bookModel->title = (string) ($doc['title'] ?? '');
            $bookModel->description = isset($doc['description']) ? (string) $doc['description'] : null;

            $targetDewey = $categoryTargetDewey->resolve(
                $bookModel,
                $legacyCatInt,
                $legacyBookToCategory,
                $legacyCategoryIntToCode,
                $legacyCategoryIdToDewey,
                $legacyCategoryCodeToDewey,
                $titleRules,
            );

            $categoryId = $deweyToCategoryId[$targetDewey ?? '000'] ?? $deweyToCategoryId['000'];
            if (! isset($deweyToCategoryId[$targetDewey ?? ''])) {
                $unresolved++;
            }

            $authorIds = $snapshot->refAuthorInts($doc['author_ids'] ?? null);
            $publisherIds = $snapshot->refPublisherInts($doc['publisher_ids'] ?? null);
            $publisherId = $snapshot->refPublisherInt($doc['publisher_id'] ?? null);
            if ($publisherId === null && $publisherIds !== []) {
                $publisherId = $publisherIds[0];
            }
            if ($publisherIds === [] && $publisherId !== null) {
                $publisherIds = [$publisherId];
            }

            $warehouseId = $snapshot->refWarehouseInt($doc['warehouse_id'] ?? null);

            $bookRows[] = [
                'id' => $bookIntId,
                'title' => (string) ($doc['title'] ?? ''),
                'author_ids' => json_encode($authorIds, JSON_UNESCAPED_UNICODE),
                'category_id' => $categoryId,
                'size' => $this->nullableString($doc, 'size'),
                'weight' => $this->nullableFloat($doc, 'weight'),
                'cover_image' => $this->nullableString($doc, 'cover_image'),
                'cover_image_thumb' => $this->nullableString($doc, 'cover_image_thumb'),
                'has_cover' => $this->boolInt($doc, 'has_cover', false),
                'description' => $this->nullableString($doc, 'description'),
                'price' => $this->nullableFloat($doc, 'price') ?? 0,
                'prices' => $this->jsonOrNull($doc['prices'] ?? null),
                'pages' => $this->nullableInt($doc, 'pages'),
                'isbn' => $this->nullableString($doc, 'isbn'),
                'publish_year' => $this->nullableInt($doc, 'publish_year'),
                'edition_number' => $this->nullableInt($doc, 'edition_number'),
                'binding_type' => $this->nullableString($doc, 'binding_type'),
                'paper_type' => $this->nullableString($doc, 'paper_type'),
                'publisher_id' => $publisherId,
                'publisher_ids' => json_encode($publisherIds, JSON_UNESCAPED_UNICODE),
                'warehouse_id' => $warehouseId,
                'stock_quantity' => (int) ($doc['stock_quantity'] ?? 0),
                'discount_percent' => $this->nullableFloat($doc, 'discount_percent'),
                'condition' => $this->nullableString($doc, 'condition') ?? 'new',
                'is_visible' => $this->boolInt($doc, 'is_visible', true),
                'is_sold' => $this->boolInt($doc, 'is_sold', false),
                'created_at' => $this->timestamp($doc, 'created_at'),
                'updated_at' => $this->timestamp($doc, 'updated_at'),
            ];

            foreach ($authorIds as $authorId) {
                $pivotAuthors[$authorId.'|'.$bookIntId] = ['author_id' => $authorId, 'book_id' => $bookIntId];
            }
            foreach (array_unique(array_filter([$publisherId, ...$publisherIds])) as $pubId) {
                $pivotPublishers[$pubId.'|'.$bookIntId] = ['publisher_id' => $pubId, 'book_id' => $bookIntId];
            }
        }

        $this->info('Mongo books loaded: '.count($bookRows));
        if ($unresolved > 0) {
            $this->warn("Books fallback to 000 for unresolved Dewey: {$unresolved}");
        }

        if ($dryRun) {
            $this->info('Dry run — no database writes.');

            return self::SUCCESS;
        }

        if (! $this->option('skip-truncate')) {
            DB::statement('SET FOREIGN_KEY_CHECKS=0');
            DB::table('book_publisher')->truncate();
            DB::table('author_book')->truncate();
            DB::table('books')->truncate();
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }

        DB::transaction(function () use ($bookRows, $pivotAuthors, $pivotPublishers) {
            foreach (array_chunk($bookRows, 250) as $chunk) {
                DB::table('books')->insert($chunk);
            }

            if ($pivotAuthors !== []) {
                foreach (array_chunk(array_values($pivotAuthors), 500) as $chunk) {
                    DB::table('author_book')->insert($chunk);
                }
            }

            if ($pivotPublishers !== []) {
                foreach (array_chunk(array_values($pivotPublishers), 500) as $chunk) {
                    DB::table('book_publisher')->insert($chunk);
                }
            }
        });

        $catalogService->forgetCatalogCache();
        $this->info('Books table remigrated from MongoDB with MySQL category links.');

        return self::SUCCESS;
    }

    private function bootstrapMongoAutoload(): void
    {
        $autoload = base_path('../api/vendor/autoload.php');
        if (is_file($autoload)) {
            require_once $autoload;
        }
    }

    /**
     * @param  array<string, mixed>  $doc
     */
    private function nullableString(array $doc, string $key): ?string
    {
        if (! isset($doc[$key]) || $doc[$key] === '' || $doc[$key] === null) {
            return null;
        }
        if (is_array($doc[$key])) {
            return json_encode($doc[$key], JSON_UNESCAPED_UNICODE);
        }

        return (string) $doc[$key];
    }

    /**
     * @param  array<string, mixed>  $doc
     */
    private function nullableFloat(array $doc, string $key): ?float
    {
        if (! isset($doc[$key]) || $doc[$key] === '' || ! is_numeric($doc[$key])) {
            return null;
        }

        return (float) $doc[$key];
    }

    /**
     * @param  array<string, mixed>  $doc
     */
    private function nullableInt(array $doc, string $key): ?int
    {
        if (! isset($doc[$key]) || $doc[$key] === '' || ! is_numeric($doc[$key])) {
            return null;
        }

        return (int) $doc[$key];
    }

    /**
     * @param  array<string, mixed>  $doc
     */
    private function boolInt(array $doc, string $key, bool $default): int
    {
        if (! isset($doc[$key])) {
            return $default ? 1 : 0;
        }

        return filter_var($doc[$key], FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
    }

    private function jsonOrNull(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_string($value)) {
            return $value;
        }

        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * @param  array<string, mixed>  $doc
     */
    private function timestamp(array $doc, string $key): string
    {
        $value = $doc[$key] ?? null;
        if (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}/', $value)) {
            return substr(str_replace('T', ' ', $value), 0, 19);
        }

        return gmdate('Y-m-d H:i:s');
    }
}