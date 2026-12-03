<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;

/**
 * One entry point after importing mongodb_data.sql (or similar legacy catalog).
 *
 * Order: seed Dewey → seed Islamic sciences → apply corrections → migrate off legacy rows → apply again.
 */
class NormalizeCatalogCategoriesCommand extends Command
{
    protected $signature = 'catalog:normalize-categories
                            {--dry-run : Pass --dry-run to book migration and correction steps only}
                            {--skip-migrate : Keep legacy category rows (still reassigns book FKs when not dry-run)}
                            {--skip-legacy-sql : Corrections use title rules only (no mongodb_data.sql)}';

    protected $description = 'Run the full category normalization pipeline (Dewey + Islamic + legacy cleanup)';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $this->info('Step 1/6: Dewey schedule (categories:seed-dewey --force)');
        if ($this->runStep('categories:seed-dewey', ['--force' => true]) !== self::SUCCESS) {
            return self::FAILURE;
        }

        $this->info('Step 2/6: Islamic sciences (categories:seed-islamic --force)');
        if ($this->runStep('categories:seed-islamic', ['--force' => true]) !== self::SUCCESS) {
            return self::FAILURE;
        }

        $applyOptions = [
            '--skip-seed' => true,
            '--skip-legacy-sql' => $this->option('skip-legacy-sql'),
            ...($dryRun ? ['--dry-run' => true] : []),
        ];

        $this->info('Step 3/6: Book corrections (first pass)');
        if ($this->runStep('books:apply-category-corrections', $applyOptions) !== self::SUCCESS) {
            return self::FAILURE;
        }

        if (! $this->option('skip-migrate')) {
            $this->info('Step 4/6: Migrate books off legacy categories');
            $migrateOpts = $dryRun ? ['--dry-run' => true] : [];
            if ($this->runStep('categories:migrate-books-to-dewey', $migrateOpts) !== self::SUCCESS) {
                return self::FAILURE;
            }
        } else {
            $this->warn('Step 4/6: skipped (--skip-migrate)');
        }

        $this->info('Step 5/6: Book corrections (second pass)');
        if ($this->runStep('books:apply-category-corrections', $applyOptions) !== self::SUCCESS) {
            return self::FAILURE;
        }

        $this->info('Step 6/6: Repair book → category FKs (current Dewey rows)');
        $repairOpts = $dryRun ? ['--dry-run' => true] : [];
        if ($this->runStep('books:repair-category-links', $repairOpts) !== self::SUCCESS) {
            return self::FAILURE;
        }

        if (! $dryRun) {
            $this->runStep('catalog:clear-cache', []);
        }

        $this->info('Catalog category normalization finished.');

        return self::SUCCESS;
    }

    /**
     * @param  array<string, mixed>  $options
     */
    private function runStep(string $command, array $options): int
    {
        $exitCode = Artisan::call($command, $options);
        $output = trim(Artisan::output());
        if ($output !== '') {
            $this->line($output);
        }

        return $exitCode === 0 ? self::SUCCESS : self::FAILURE;
    }
}