<?php

namespace App\Console\Commands;

use App\Infrastructure\Services\CachedCatalogService;
use App\Models\Book;
use App\Models\Category;
use App\Support\CategorySchedule;
use Illuminate\Console\Command;

class MigrateBooksToDeweyCategoriesCommand extends Command
{
    protected $signature = 'categories:migrate-books-to-dewey
                            {--dry-run : Report changes without writing}
                            {--skip-delete : Reassign books only; keep legacy category rows}';

    protected $description = 'Reassign books to Dewey schedule categories and remove legacy category rows';

    /** @var array<string, string> dewey_code => category id */
    private array $deweyToCategoryId = [];

    /** @var array<string, true> */
    private array $scheduleDeweyCodes = [];

    public function handle(CachedCatalogService $catalogService): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $skipDelete = (bool) $this->option('skip-delete');

        $this->loadScheduleMaps();

        $scheduleIds = collect($this->deweyToCategoryId)->values()->unique()->all();
        $legacyCategories = Category::query()
            ->whereNotIn('id', $scheduleIds)
            ->get();

        if ($legacyCategories->isEmpty()) {
            $this->info('No legacy categories; nothing to migrate.');

            return self::SUCCESS;
        }

        $legacyToSchedule = [];
        foreach ($legacyCategories as $legacy) {
            $targetDewey = $this->resolveTargetDewey($legacy);
            $newId = $this->deweyToCategoryId[$targetDewey] ?? $this->deweyToCategoryId['000'];
            $legacyToSchedule[(string) $legacy->id] = $newId;
        }

        $bookUpdates = 0;
        foreach ($legacyToSchedule as $oldId => $newId) {
            $count = Book::query()->where('category_id', $oldId)->count();
            if ($count === 0) {
                continue;
            }
            $bookUpdates += $count;
            if (! $dryRun) {
                Book::query()->where('category_id', $oldId)->update(['category_id' => $newId]);
            }
        }

        $this->info("Books reassigned: {$bookUpdates}".($dryRun ? ' (dry run)' : ''));

        if ($skipDelete) {
            $this->warn('Skipping deletion of legacy categories (--skip-delete).');

            return self::SUCCESS;
        }

        $deleted = 0;
        if ($dryRun) {
            $deleted = $legacyCategories->count();
        } else {
            $deleted = Category::query()
                ->whereNotIn('id', $scheduleIds)
                ->delete();
            $catalogService->forgetCatalogCache();
        }

        $this->info("Legacy categories removed: {$deleted}".($dryRun ? ' (dry run)' : ''));

        return self::SUCCESS;
    }

    private function loadScheduleMaps(): void
    {
        $this->scheduleDeweyCodes = CategorySchedule::deweyCodeSet();

        foreach (array_keys($this->scheduleDeweyCodes) as $code) {
            $category = Category::query()->where('dewey_code', $code)->first();
            if ($category !== null) {
                $this->deweyToCategoryId[$code] = (string) $category->id;
            }
        }

        if (! isset($this->deweyToCategoryId['000'])) {
            $this->error('Dewey schedule categories are missing. Run categories:seed-dewey first.');

            exit(self::FAILURE);
        }
    }

    private function resolveTargetDewey(Category $legacy): string
    {
        $raw = (string) ($legacy->dewey_code ?? '');
        $digits = preg_replace('/\D/', '', $raw) ?? '';

        if ($digits !== '' && isset($this->scheduleDeweyCodes[$digits])) {
            return $digits;
        }

        if ($digits === '') {
            return $this->fallbackFromTitles($legacy);
        }

        $n = (int) substr(str_pad($digits, 3, '0', STR_PAD_LEFT), 0, 3);
        if ($n > 999) {
            $n = 999;
        }

        $division = str_pad((string) ((int) floor($n / 10) * 10), 3, '0', STR_PAD_LEFT);
        if (isset($this->scheduleDeweyCodes[$division])) {
            return $division;
        }

        $main = str_pad((string) ((int) floor($n / 100) * 100), 3, '0', STR_PAD_LEFT);
        if (isset($this->scheduleDeweyCodes[$main])) {
            return $main;
        }

        return $this->fallbackFromTitles($legacy);
    }

    private function fallbackFromTitles(Category $legacy): string
    {
        $text = mb_strtolower(
            (($legacy->subject_title_en ?? '').' '.($legacy->subject_title_ar ?? '')),
            'UTF-8'
        );

        $keywords = [
            '200' => ['religion', 'islam', 'quran', 'hadith', 'دين', 'إسلام', 'قرآن'],
            '300' => ['social', 'politic', 'econom', 'law', 'مجتمع', 'سياس', 'اقتصاد', 'قانون'],
            '400' => ['language', 'linguist', 'لغة', 'نحو', 'gramm'],
            '500' => ['science', 'math', 'physics', 'chem', 'biology', 'علوم', 'رياض', 'فيزياء'],
            '600' => ['medic', 'health', 'technolog', 'engineer', 'طب', 'صحة', 'هندسة'],
            '700' => ['art', 'music', 'sport', 'فن', 'موسيق', 'رياضة'],
            '800' => ['literature', 'poetry', 'novel', 'أدب', 'شعر', 'رواية'],
            '900' => ['history', 'geograph', 'biograph', 'تاريخ', 'جغراف', 'سيرة'],
            '100' => ['philosoph', 'psycholog', 'فلسف', 'نفس'],
        ];

        foreach ($keywords as $mainCode => $needles) {
            foreach ($needles as $needle) {
                if ($needle !== '' && str_contains($text, $needle)) {
                    return $mainCode;
                }
            }
        }

        return '000';
    }
}