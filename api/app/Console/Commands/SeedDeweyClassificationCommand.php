<?php

namespace App\Console\Commands;

use App\Models\Category;
use Illuminate\Console\Command;

class SeedDeweyClassificationCommand extends Command
{
    protected $signature = 'categories:seed-dewey {--force : Update titles on existing schedule rows}';

    protected $description = 'Upsert Dewey main classes and subdivisions (parent_id hierarchy)';

    public function handle(): int
    {
        $schedule = require database_path('data/dewey_classification_schedule.php');
        $force = (bool) $this->option('force');
        $created = 0;
        $updated = 0;

        foreach ($schedule as $main) {
            $parent = Category::query()->where('dewey_code', $main['code'])->first();
            if ($parent === null) {
                $parent = Category::query()->create([
                    'dewey_code' => $main['code'],
                    'subject_title_en' => $main['name_en'],
                    'subject_title_ar' => $main['name_ar'],
                    'subject_number' => $main['code'],
                    'parent_id' => null,
                ]);
                $created++;
            } elseif ($force) {
                $parent->update([
                    'subject_title_en' => $main['name_en'],
                    'subject_title_ar' => $main['name_ar'],
                    'parent_id' => null,
                ]);
                $updated++;
            } elseif ($parent->parent_id !== null) {
                $parent->update(['parent_id' => null]);
                $updated++;
            }

            $parentId = (string) $parent->getKey();
            foreach ($main['divisions'] as [$code, $en, $ar]) {
                $child = Category::query()->where('dewey_code', $code)->first();
                $payload = [
                    'dewey_code' => $code,
                    'subject_title_en' => $en,
                    'subject_title_ar' => $ar,
                    'subject_number' => $code,
                    'parent_id' => $parentId,
                ];
                if ($child === null) {
                    Category::query()->create($payload);
                    $created++;
                } elseif ($force) {
                    $child->update($payload);
                    $updated++;
                } elseif ((string) $child->parent_id !== $parentId) {
                    $child->update(['parent_id' => $parentId]);
                    $updated++;
                }
            }
        }

        $this->info("Dewey schedule: {$created} created, {$updated} updated.");

        return self::SUCCESS;
    }
}
