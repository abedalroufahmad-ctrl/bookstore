<?php

namespace App\Console\Commands;

use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use App\Models\Publisher;
use App\Models\Warehouse;
use App\Support\CatalogCache;
use Illuminate\Console\Command;
use Symfony\Component\Process\Process;

class ImportSyrianPublishersCommand extends Command
{
    protected $signature = 'books:import-syrian-publishers
                            {publishers?* : Slug or Arabic name. Default: kalam (دار القلم)}
                            {--limit=0 : Max books per publisher. 0 imports every title on the catalog page}
                            {--dry-run : Print what would be saved}
                            {--stock=5 : Stock for newly created books}
                            {--price=0 : Price for newly created books}
                            {--sleep=200 : Pause between book pages, in milliseconds}
                            {--warehouse= : Warehouse id. Default: the publisher warehouse in Damascus}';

    protected $description = 'Import Syrian publisher books (author, category, summary, pages) from the publishers union catalog and seed them';

    private const SOURCE = 'https://syrianpublishers.com';

    /** @var array<string, string> */
    private const ALIASES = [
        'دار القلم' => 'kalam',
        'دار الفكر' => 'fikr',
        'الدار الشامية' => 'shamiah',
    ];

    /**
     * Union catalog section names → Dewey codes already used by this store.
     *
     * @var array<string, string>
     */
    private const SECTION_DEWEY = [
        'القرآن' => '291',
        'التفسير' => '295',
        'الحديث' => '292',
        'السيرة' => '296',
        'الفقه' => '293',
        'أصول الفقه' => '293',
        'العقيدة' => '294',
        'التصوف' => '298',
        'الأخلاق' => '298',
        'التراجم' => '920',
        'الأنساب' => '920',
        'الجغرافيا' => '910',
        'التاريخ' => '900',
        'الأدب' => '890',
        'الشعر' => '890',
        'اللغة' => '490',
        'النحو' => '490',
        'البلاغة' => '890',
        'الفلسفة' => '100',
        'علم النفس' => '150',
        'التربية' => '370',
        'التعليم' => '370',
        'الاقتصاد' => '330',
        'القانون' => '340',
        'السياسة' => '320',
        'الطب' => '610',
        'الصحة' => '610',
        'الإدارة' => '650',
        'الاجتماع' => '300',
        'الإسلام' => '299',
        'الدين' => '200',
        'المعارف' => '000',
    ];

    public function handle(): int
    {
        $names = $this->argument('publishers');
        if ($names === []) {
            $names = ['kalam'];
        }

        $created = 0;
        $updated = 0;
        $failed = 0;

        foreach ($names as $name) {
            $url = $this->publisherUrl((string) $name);
            if ($url === null) {
                $this->error("Unknown publisher [{$name}]. Pass a slug such as kalam, or run with a full catalog URL.");
                $failed++;

                continue;
            }

            $this->info("Publisher catalog: {$url}");
            [$okCreated, $okUpdated, $okFailed] = $this->importPublisher($url);
            $created += $okCreated;
            $updated += $okUpdated;
            $failed += $okFailed;
        }

        if (! $this->option('dry-run') && ($created + $updated) > 0) {
            CatalogCache::bump();
        }

        $this->info("Done. created={$created} updated={$updated} failed={$failed}");

        return $failed > 0 && $created + $updated === 0 ? self::FAILURE : self::SUCCESS;
    }

    /**
     * @return array{0: int, 1: int, 2: int}
     */
    private function importPublisher(string $url): array
    {
        $html = $this->fetch($url);
        if ($html === null) {
            return [0, 0, 1];
        }

        $profile = $this->publisherProfile($html, $url);
        $links = $this->bookLinks($html);
        $limit = (int) $this->option('limit');
        if ($limit > 0) {
            $links = array_slice($links, 0, $limit);
        }

        $this->info($profile['name'].' — '.count($links).' titles');

        if ($this->option('dry-run')) {
            foreach ($links as $link) {
                $this->line('  '.$link);
            }

            return [0, 0, 0];
        }

        $publisher = Publisher::query()->firstOrCreate(
            ['name' => $profile['name']],
            ['name' => $profile['name']]
        );
        $this->fillPublisher($publisher, $profile);
        $warehouse = $this->warehouseFor($publisher);

        $created = 0;
        $updated = 0;
        $failed = 0;
        $sleepMs = max(0, (int) $this->option('sleep'));

        foreach ($links as $index => $link) {
            if ($index > 0 && $sleepMs > 0) {
                usleep($sleepMs * 1000);
            }

            $page = $this->fetch($link);
            if ($page === null) {
                $this->error("  failed {$link}");
                $failed++;

                continue;
            }

            $book = $this->parseBook($page, $link);
            if ($book['title'] === '') {
                $this->error("  no title {$link}");
                $failed++;

                continue;
            }

            $saved = $this->upsertBook($publisher, $warehouse, $book);
            if ($saved === 'created') {
                $created++;
                $this->line("  + {$book['title']}");
            } else {
                $updated++;
                $this->line("  ~ {$book['title']}");
            }
        }

        return [$created, $updated, $failed];
    }

    private function publisherUrl(string $name): ?string
    {
        $name = trim($name);
        if (str_starts_with($name, 'http://') || str_starts_with($name, 'https://')) {
            return $name;
        }

        $slug = self::ALIASES[$name] ?? $name;
        $slug = trim($slug, "/ \t");
        if ($slug === '' || str_contains($slug, '..') || preg_match('/\s/u', $slug) === 1) {
            return null;
        }

        return self::SOURCE.'/book_publisher/'.rawurlencode($slug).'/';
    }

    private function fetch(string $url): ?string
    {
        $process = new Process([
            'curl', '-fsS', '--ipv4', '--max-time', '60',
            '-A', 'bookstore-catalog/1.0',
            '-H', 'Accept: text/html',
            $url,
        ]);
        $process->setTimeout(70);
        $process->run();

        if (! $process->isSuccessful()) {
            $this->error(trim($process->getErrorOutput()) !== '' ? trim($process->getErrorOutput()) : "Failed to fetch {$url}");

            return null;
        }

        $body = $process->getOutput();

        return $body !== '' ? $body : null;
    }

    /**
     * @return array{name: string, address: ?string, phone: ?string, email: ?string, website: string, city: ?string}
     */
    private function publisherProfile(string $html, string $url): array
    {
        $name = 'دار نشر';
        if (preg_match('/<title>(.*?)<\/title>/su', $html, $match) === 1) {
            $title = trim(html_entity_decode(strip_tags($match[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $name = trim((string) preg_split('/\s+[–—|-]\s+/u', $title)[0]);
        }

        $fields = [];
        if (preg_match_all('/<h5>\s*([^:<]+):\s*(.*?)<\/h5>/su', $html, $matches, PREG_SET_ORDER) > 0) {
            foreach ($matches as $row) {
                $label = trim(html_entity_decode(strip_tags($row[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                $value = trim(html_entity_decode(strip_tags($row[2]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                if ($label !== '' && $value !== '') {
                    $fields[$label] = $value;
                }
            }
        }

        $city = $fields['المدينة'] ?? null;
        $street = $fields['العنوان'] ?? null;
        $address = trim(implode('، ', array_filter([$city, $street])));

        return [
            'name' => $name !== '' ? $name : 'دار نشر',
            'address' => $address !== '' ? $address : null,
            'phone' => $fields['الهاتف'] ?? null,
            'email' => $fields['ايميل'] ?? null,
            'website' => $url,
            'city' => $city,
        ];
    }

    /**
     * @return list<string>
     */
    private function bookLinks(string $html): array
    {
        $scope = $html;
        if (preg_match('/<table[^>]*id="publishers".*?<\/table>/su', $html, $table) === 1) {
            $scope = $table[0];
        }
        preg_match_all('/href="(https:\/\/syrianpublishers\.com\/book\/[^"]+)"/u', $scope, $matches);
        $links = [];
        foreach ($matches[1] as $href) {
            $links[$href] = $href;
        }

        return array_values($links);
    }

    /**
     * @param  array{name: string, address: ?string, phone: ?string, email: ?string, website: string, city: ?string}  $profile
     */
    private function fillPublisher(Publisher $publisher, array $profile): void
    {
        $dirty = false;
        foreach (['address', 'phone', 'email', 'website'] as $field) {
            if (($publisher->{$field} === null || $publisher->{$field} === '') && ! empty($profile[$field])) {
                $publisher->{$field} = $profile[$field];
                $dirty = true;
            }
        }
        if ($dirty) {
            $publisher->save();
        }
    }

    private function warehouseFor(Publisher $publisher): Warehouse
    {
        $given = trim((string) $this->option('warehouse'));
        if ($given !== '') {
            $warehouse = Warehouse::query()->find($given);
            if ($warehouse instanceof Warehouse) {
                return $warehouse;
            }
            $this->warn("Warehouse {$given} was not found. Using the publisher warehouse.");
        }

        $existing = Warehouse::query()->where('publisher_id', (string) $publisher->getKey())->first();
        if ($existing instanceof Warehouse) {
            return $existing;
        }

        return Warehouse::query()->create([
            'name' => 'مستودع '.$publisher->name,
            'address' => $publisher->address,
            'country' => 'Syria',
            'city' => 'Damascus',
            'phone' => $publisher->phone,
            'email' => $publisher->email,
            'publisher_id' => (string) $publisher->getKey(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function parseBook(string $html, string $url): array
    {
        $block = $html;
        if (preg_match('/<article class="blog-content">(.*?)<\/article>/su', $html, $match) === 1) {
            $block = $match[1];
        }

        $cover = null;
        if (preg_match('/<img[^>]+src="([^"]+)"/u', $block, $image) === 1) {
            $cover = html_entity_decode($image[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        $text = html_entity_decode(strip_tags(str_replace(['<br>', '<br/>', '<br />'], "\n", $block)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $lines = preg_split('/\R/u', $text) ?: [];
        $fields = [];
        $summary = [];
        $inSummary = false;
        foreach ($lines as $line) {
            $line = trim(preg_replace('/\s+/u', ' ', $line) ?? '');
            if ($line === '' || $line === 'عودة') {
                if ($inSummary && $line === 'عودة') {
                    break;
                }

                continue;
            }
            if (str_starts_with($line, 'اللمحة')) {
                $inSummary = true;
                $value = trim((string) preg_replace('/^اللمحة\s*:\s*/u', '', $line));
                if ($value !== '') {
                    $summary[] = $value;
                }

                continue;
            }
            if ($inSummary) {
                $summary[] = $line;

                continue;
            }
            if (preg_match('/^([^:]+):\s*(.*)$/u', $line, $parts) === 1) {
                $fields[trim($parts[1])] = trim($parts[2]);
            }
        }

        $title = '';
        if (preg_match('/<h3>\s*(.*?)\s*<\/h3>/su', $html, $heading) === 1) {
            $title = trim(html_entity_decode(strip_tags($heading[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        }

        return [
            'title' => $title,
            'source_url' => $url,
            'author' => $fields['المؤلف'] ?? '',
            'year' => $this->digits($fields['تاريخ النشر'] ?? ''),
            'edition' => $this->editionNumber($fields['رقم الطبعة'] ?? ''),
            'size' => $this->nullable($fields['القياس'] ?? ''),
            'pages' => $this->digits($fields['عدد الصفحات'] ?? ''),
            'binding' => $this->nullable($fields['نوع الغلاف'] ?? ''),
            'paper' => $this->nullable($fields['نوع الورق'] ?? ''),
            'main_category' => $fields['التصنيف الرئيسي'] ?? '',
            'sub_category' => $fields['التصنيف الفرعي'] ?? '',
            'description' => $this->nullable(implode(' ', $summary)),
            'cover' => $cover,
            'isbn' => $this->isbnFrom($cover),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function upsertBook(Publisher $publisher, Warehouse $warehouse, array $data): string
    {
        $authorIds = $this->authorIds((string) $data['author']);
        $categoryId = $this->categoryId((string) $data['sub_category'], (string) $data['main_category']);
        $publisherId = (string) $publisher->getKey();

        $book = null;
        $isbn = $data['isbn'];
        if (is_string($isbn) && $isbn !== '') {
            $digits = preg_replace('/\D/', '', $isbn) ?? '';
            $book = Book::query()
                ->where('isbn', $isbn)
                ->orWhere('isbn', $digits)
                ->first();
        }
        if (! $book instanceof Book) {
            $book = Book::query()
                ->where('title', $data['title'])
                ->where('publisher_id', $publisherId)
                ->first();
        }

        $payload = [
            'title' => $data['title'],
            'author_ids' => $authorIds,
            'category_id' => $categoryId,
            'description' => $data['description'],
            'pages' => $data['pages'],
            'publish_year' => $data['year'],
            'edition_number' => $data['edition'],
            'size' => $data['size'],
            'binding_type' => $data['binding'],
            'paper_type' => $data['paper'],
            'cover_image' => $data['cover'],
            'cover_image_thumb' => $data['cover'],
            'isbn' => $isbn,
            'publisher_id' => $publisherId,
            'publisher_ids' => [$publisherId],
            'warehouse_id' => (string) $warehouse->getKey(),
        ];

        if ($book instanceof Book) {
            if ((float) $book->price > 0) {
                unset($payload['warehouse_id']);
            }
            foreach (['description', 'cover_image', 'cover_image_thumb', 'isbn', 'pages', 'size', 'binding_type', 'paper_type'] as $field) {
                if (($payload[$field] === null || $payload[$field] === '') && ! empty($book->{$field})) {
                    $payload[$field] = $book->{$field};
                }
            }
            $book->fill($payload);
            $book->save();

            return 'updated';
        }

        Book::query()->create($payload + [
            'price' => (float) $this->option('price'),
            'stock_quantity' => (int) $this->option('stock'),
            'condition' => 'new',
            'is_visible' => true,
            'is_sold' => false,
        ]);

        return 'created';
    }

    /**
     * @return list<string>
     */
    private function authorIds(string $raw): array
    {
        $parts = preg_split('/\s*[|؛\/]\s*/u', $raw) ?: [];
        $ids = [];
        foreach ($parts as $name) {
            $name = trim($name);
            if ($name === '' || $name === '-') {
                continue;
            }
            $author = Author::query()->firstOrCreate(['name' => $name]);
            $ids[] = (string) $author->getKey();
        }

        return $ids;
    }

    private function categoryId(string $sub, string $main): ?string
    {
        $code = $this->deweyCode($sub) ?? $this->deweyCode($main);

        if ($code === null) {
            return null;
        }

        $category = Category::query()->where('dewey_code', $code)->orderBy('_id')->first();

        return $category instanceof Category ? (string) $category->getKey() : null;
    }

    private function deweyCode(string $label): ?string
    {
        $label = trim($label);
        if ($label === '') {
            return null;
        }

        $code = null;
        $best = 0;
        foreach (self::SECTION_DEWEY as $needle => $dewey) {
            if ($needle !== '' && mb_stripos($label, $needle) !== false && mb_strlen($needle) > $best) {
                $code = $dewey;
                $best = mb_strlen($needle);
            }
        }

        return $code;
    }

    private function editionNumber(string $value): ?int
    {
        $words = [
            'الأولى' => 1, 'الاولى' => 1, 'الثانية' => 2, 'الثالثة' => 3, 'الرابعة' => 4,
            'الخامسة' => 5, 'السادسة' => 6, 'السابعة' => 7, 'الثامنة' => 8, 'التاسعة' => 9, 'العاشرة' => 10,
        ];
        foreach ($words as $word => $number) {
            if (mb_stripos($value, $word) !== false) {
                return $number;
            }
        }

        return $this->digits($value);
    }

    private function isbnFrom(?string $cover): ?string
    {
        if ($cover === null) {
            return null;
        }
        if (preg_match('/(97[89](?:-?\d){10})/u', $cover, $match) !== 1) {
            return null;
        }

        return $match[1];
    }

    private function digits(string $value): ?int
    {
        if (preg_match('/(\d{1,6})/u', $value, $match) !== 1) {
            return null;
        }

        return (int) $match[1];
    }

    private function nullable(string $value): ?string
    {
        $value = trim($value);

        return $value === '' ? null : $value;
    }
}
