<?php

namespace App\Console\Commands;

use App\Models\Category;
use Illuminate\Console\Command;

class SeedIslamicSciencesCategoriesCommand extends Command
{
    protected $signature = 'categories:seed-islamic {--force : Update titles on existing rows}';

    protected $description = 'Upsert Islamic sciences categories (291–299) under Religion (200)';

    public function handle(): int
    {
        $data = require database_path('data/islamic_sciences_categories.php');
        $parentCode = $data['parent_dewey_code'];
        $force = (bool) $this->option('force');

        $parent = Category::query()->where('dewey_code', $parentCode)->whereNull('parent_id')->first();
        if ($parent === null) {
            $this->error("Parent category {$parentCode} not found. Run categories:seed-dewey first.");

            return self::FAILURE;
        }

        $created = 0;
        $updated = 0;

        foreach ($data['categories'] as $row) {
            $existing = Category::query()->where('dewey_code', $row['dewey_code'])->first();
            $payload = [
                'dewey_code' => $row['dewey_code'],
                'subject_title_en' => $row['subject_title_en'],
                'subject_title_ar' => $row['subject_title_ar'],
                'subject_number' => $row['dewey_code'],
                'parent_id' => $parent->id,
            ];

            if ($existing === null) {
                Category::query()->create($payload);
                $created++;
            } elseif ($force) {
                $existing->update($payload);
                $updated++;
            } elseif ($existing->parent_id !== $parent->id) {
                $existing->update(['parent_id' => $parent->id]);
                $updated++;
            }
        }

        $this->info("Islamic sciences categories: {$created} created, {$updated} updated.");

        return self::SUCCESS;
    }
}