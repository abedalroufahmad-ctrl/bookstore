<?php

namespace Tests\Unit\Infrastructure\Catalog;

use App\Infrastructure\Catalog\LegacyBookCategorySqlReader;
use PHPUnit\Framework\TestCase;

class LegacyBookCategorySqlReaderTest extends TestCase
{
    private LegacyBookCategorySqlReader $reader;

    protected function setUp(): void
    {
        parent::setUp();
        $this->reader = new LegacyBookCategorySqlReader;
    }

    public function test_parses_only_books_insert_rows(): void
    {
        $path = dirname(__DIR__, 3).'/fixtures/legacy_books_snippet.sql';

        $map = $this->reader->bookIdToLegacyCategoryId($path);

        $this->assertSame([1001 => 14, 1002 => 99], $map);
    }

    public function test_missing_file_returns_empty_map(): void
    {
        $this->assertSame([], $this->reader->bookIdToLegacyCategoryId('/nonexistent/mongodb_data.sql'));
    }
}