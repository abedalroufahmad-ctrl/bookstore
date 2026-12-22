<?php

namespace Tests\Unit\Infrastructure\Catalog;

use App\Infrastructure\Catalog\BookCategoryCorrectionResolver;
use App\Models\Book;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class BookCategoryCorrectionResolverTest extends TestCase
{
    private BookCategoryCorrectionResolver $resolver;

    /** @var array<int, string> */
    private array $legacyCategoryIdToDewey;

    /** @var array<string, true> */
    private array $rescanDeweyCodes;

    /** @var list<array{target: string, any: list<string>, unless?: list<string>}> */
    private array $titleRules;

    protected function setUp(): void
    {
        parent::setUp();
        $this->resolver = new BookCategoryCorrectionResolver;

        $config = require dirname(__DIR__, 4).'/database/data/book_category_corrections.php';
        $this->legacyCategoryIdToDewey = $config['legacy_mongo_category_id_to_dewey'];
        $this->titleRules = $config['title_rules'];
        $this->rescanDeweyCodes = array_fill_keys($config['rescan_dewey_codes'], true);
    }

    public function test_legacy_fiqh_category_maps_to_293(): void
    {
        $book = $this->book(103, 'عنوان عام');
        $legacy = [103 => 14];

        [$dewey, $source] = $this->resolver->resolve(
            $book,
            '090',
            $legacy,
            $this->legacyCategoryIdToDewey,
            $this->rescanDeweyCodes,
            $this->titleRules,
        );

        $this->assertSame('293', $dewey);
        $this->assertSame('legacy_sql', $source);
    }

    public function test_tafsir_in_title_overrides_legacy_quran_mapping(): void
    {
        $book = $this->book(200, 'التفسير الوجيز على هامش القرآن العظيم');
        $legacy = [200 => 18];

        [$dewey, $source] = $this->resolver->resolve(
            $book,
            '090',
            $legacy,
            $this->legacyCategoryIdToDewey,
            $this->rescanDeweyCodes,
            $this->titleRules,
        );

        $this->assertSame('295', $dewey);
        $this->assertSame('title_rules', $source);
    }

    public function test_modern_poetry_title_does_not_match_hadith_rule(): void
    {
        $book = $this->book(289, 'الاتجاهات الأساسية للشعر الحديث في الإمارات');

        [$dewey] = $this->resolver->resolve(
            $book,
            '090',
            [],
            $this->legacyCategoryIdToDewey,
            $this->rescanDeweyCodes,
            $this->titleRules,
        );

        $this->assertNotSame('292', $dewey);
    }

    public function test_linguistic_fiqh_excluded_from_islamic_jurisprudence(): void
    {
        $book = $this->book(56, 'الاشتقاق وعلم الدلالة وفقه اللغة');

        [$dewey] = $this->resolver->resolve(
            $book,
            '000',
            [],
            $this->legacyCategoryIdToDewey,
            $this->rescanDeweyCodes,
            $this->titleRules,
        );

        $this->assertNotSame('293', $dewey);
    }

    #[DataProvider('titleRuleTargetsProvider')]
    public function test_title_rule_targets_on_rescan_division(string $title, string $expectedDewey): void
    {
        $book = $this->book(1, $title);

        [$dewey, $source] = $this->resolver->resolve(
            $book,
            '000',
            [],
            $this->legacyCategoryIdToDewey,
            $this->rescanDeweyCodes,
            $this->titleRules,
        );

        $this->assertSame($expectedDewey, $dewey);
        $this->assertSame('title_rules', $source);
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function titleRuleTargetsProvider(): array
    {
        return [
            'hadith' => ['صحيح البخاري', '292'],
            'aqidah' => ['مختصر العقيدة الطحاوية', '294'],
            'quran' => ['معجم ألفاظ القرآن', '291'],
        ];
    }

    public function test_stable_category_unchanged_without_legacy_or_rescan(): void
    {
        $book = $this->book(1, 'Introductory Topology');

        [$dewey, $source] = $this->resolver->resolve(
            $book,
            '510',
            [],
            $this->legacyCategoryIdToDewey,
            $this->rescanDeweyCodes,
            $this->titleRules,
        );

        $this->assertNull($dewey);
        $this->assertNull($source);
    }

    private function book(int $id, string $title, ?string $description = null): Book
    {
        $book = new Book;
        $book->id = $id;
        $book->title = $title;
        $book->description = $description;

        return $book;
    }
}