<?php

namespace Tests\Unit\Support;

use App\Support\CategorySchedule;
use Tests\TestCase;

class CategoryScheduleTest extends TestCase
{
    public function test_includes_standard_dewey_and_islamic_extension_codes(): void
    {
        $codes = CategorySchedule::deweyCodes();

        $this->assertContains('000', $codes);
        $this->assertContains('340', $codes);
        $this->assertContains('290', $codes);
        foreach (['291', '292', '293', '294', '295', '296', '297', '298', '299'] as $islamic) {
            $this->assertContains($islamic, $codes, "Missing Islamic sciences code {$islamic}");
        }
        $this->assertCount(count(array_unique($codes)), $codes, 'Schedule codes must be unique');
        $this->assertGreaterThanOrEqual(109, count($codes));
    }

    public function test_dewey_code_set_matches_list(): void
    {
        $codes = CategorySchedule::deweyCodes();
        $set = CategorySchedule::deweyCodeSet();

        $this->assertCount(count($codes), $set);
        foreach ($codes as $code) {
            $this->assertArrayHasKey($code, $set);
        }
    }
}