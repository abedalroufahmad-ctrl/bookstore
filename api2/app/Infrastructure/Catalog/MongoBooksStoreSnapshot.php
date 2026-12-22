<?php

namespace App\Infrastructure\Catalog;

use MongoDB\Client;

/**
 * Loads books_store collections with the same integer id maps as database/export_mongodb_to_sql.php.
 */
final class MongoBooksStoreSnapshot
{
    /** @var array<string, array<int, array<string, mixed>>> */
    private array $docs = [];

    /** @var array<string, array<string, int>> */
    private array $maps = [];

    public function __construct(
        private readonly string $uri,
        private readonly string $databaseName,
    ) {}

    public static function fromConfig(): self
    {
        $uri = config('database.mongodb.uri')
            ?? env('MONGODB_URI', 'mongodb://localhost:27017');
        $database = config('database.mongodb.database')
            ?? env('MONGODB_DATABASE', 'books_store');

        return new self((string) $uri, (string) $database);
    }

    public function load(): void
    {
        if (! class_exists(Client::class)) {
            throw new \RuntimeException(
                'MongoDB PHP extension/library missing. Run export from api/: composer install, ext-mongodb.'
            );
        }

        $client = new Client($this->uri);
        $db = $client->selectDatabase($this->databaseName);
        $typeMap = ['root' => 'array', 'document' => 'array', 'array' => 'array'];

        foreach (['categories', 'books'] as $name) {
            $rows = [];
            foreach ($db->selectCollection($name)->find([], ['typeMap' => $typeMap, 'sort' => ['_id' => 1]]) as $doc) {
                $rows[] = $this->normalizeDocument($doc);
            }
            $this->docs[$name] = $rows;
        }

        foreach (['authors', 'publishers', 'warehouses'] as $name) {
            $this->maps[$name] = $this->buildIdMap($db, $name, $typeMap);
        }

        $this->maps['categories'] = $this->buildIdMapFromDocs($this->docs['categories']);
        $this->maps['books'] = $this->buildIdMapFromDocs($this->docs['books']);
    }

    /** @return list<array<string, mixed>> */
    public function books(): array
    {
        return $this->docs['books'] ?? [];
    }

    /** @return list<array<string, mixed>> */
    public function categories(): array
    {
        return $this->docs['categories'] ?? [];
    }

    /** @return array<string, int> */
    public function bookIdMap(): array
    {
        return $this->maps['books'] ?? [];
    }

    /** @return array<string, int> */
    public function categoryIdMap(): array
    {
        return $this->maps['categories'] ?? [];
    }

    /** @return array<string, int> */
    public function authorIdMap(): array
    {
        return $this->maps['authors'] ?? [];
    }

    /** @return array<string, int> */
    public function publisherIdMap(): array
    {
        return $this->maps['publishers'] ?? [];
    }

    /** @return array<string, int> */
    public function warehouseIdMap(): array
    {
        return $this->maps['warehouses'] ?? [];
    }

    /**
     * @return array<int, string> legacy export category int → mongo dewey_code
     */
    public function legacyCategoryIntToDeweyCode(): array
    {
        $out = [];
        foreach ($this->docs['categories'] as $doc) {
            $oid = (string) ($doc['_id'] ?? '');
            if ($oid === '') {
                continue;
            }
            $intId = $this->maps['categories'][$oid] ?? null;
            if ($intId === null) {
                continue;
            }
            $code = trim((string) ($doc['dewey_code'] ?? ''));
            if ($code !== '') {
                $out[$intId] = $code;
            }
        }

        return $out;
    }

    public function refCategoryInt(mixed $mongoCategoryId): ?int
    {
        if ($mongoCategoryId === null || $mongoCategoryId === '') {
            return null;
        }
        $key = is_array($mongoCategoryId) && isset($mongoCategoryId['$oid'])
            ? $mongoCategoryId['$oid']
            : (string) $mongoCategoryId;

        return $this->maps['categories'][$key] ?? null;
    }

    /**
     * @return list<int>
     */
    public function refAuthorInts(mixed $authorIds): array
    {
        return $this->refIntList($this->maps['authors'], $authorIds);
    }

    public function refPublisherInt(mixed $publisherId): ?int
    {
        return $this->refInt($this->maps['publishers'], $publisherId);
    }

    /**
     * @return list<int>
     */
    public function refPublisherInts(mixed $publisherIds): array
    {
        return $this->refIntList($this->maps['publishers'], $publisherIds);
    }

    public function refWarehouseInt(mixed $warehouseId): ?int
    {
        $map = $this->maps['warehouses'] ?? [];

        return $this->refInt($map, $warehouseId);
    }

    /**
     * @param  array<string, int>  $map
     * @return list<int>
     */
    private function refIntList(array $map, mixed $value): array
    {
        if ($value === null || $value === '') {
            return [];
        }
        if (is_string($value)) {
            $decoded = json_decode($value, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                $value = $decoded;
            }
        }
        if (! is_array($value)) {
            $value = [$value];
        }
        $out = [];
        foreach ($value as $item) {
            $int = $this->refInt($map, $item);
            if ($int !== null) {
                $out[] = $int;
            }
        }

        return array_values(array_unique($out));
    }

    /**
     * @param  array<string, int>  $map
     */
    private function refInt(array $map, mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_array($value) && isset($value['$oid'])) {
            $value = $value['$oid'];
        }

        return $map[(string) $value] ?? null;
    }

  /**
     * @return array<string, int>
     */
    private function buildIdMap($db, string $collection, array $typeMap): array
    {
        $rows = [];
        foreach ($db->selectCollection($collection)->find([], ['typeMap' => $typeMap, 'sort' => ['_id' => 1]]) as $doc) {
            $rows[] = $this->normalizeDocument($doc);
        }

        return $this->buildIdMapFromDocs($rows);
    }

    /**
     * @param  list<array<string, mixed>>  $docs
     * @return array<string, int>
     */
    private function buildIdMapFromDocs(array $docs): array
    {
        $map = [];
        $next = 1;
        foreach ($docs as $doc) {
            $map[(string) $doc['_id']] = $next++;
        }

        return $map;
    }

    /**
     * @return array<string, mixed>
     */
    private function normalizeDocument(array $doc): array
    {
        if (isset($doc['_id'])) {
            if (is_object($doc['_id']) && method_exists($doc['_id'], '__toString')) {
                $doc['_id'] = (string) $doc['_id'];
            } elseif (is_array($doc['_id']) && isset($doc['_id']['$oid'])) {
                $doc['_id'] = $doc['_id']['$oid'];
            }
        }

        return $doc;
    }
}