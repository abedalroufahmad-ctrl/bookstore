<?php

namespace App\Models;

use App\Models\Concerns\PresentsDocumentId;
use App\Support\PublicStorage;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Book extends Model
{
    use PresentsDocumentId;

    protected $table = 'books';

    public $timestamps = true;

    protected $fillable = [
        'title',
        'author_ids',
        'category_id',
        'size',
        'weight',
        'cover_image',
        'cover_image_thumb',
        'has_cover',
        'description',
        'price',
        'prices',
        'pages',
        'isbn',
        'publish_year',
        'edition_number',
        'binding_type',
        'paper_type',
        'publisher_id',
        'publisher_ids',
        'warehouse_id',
        'stock_quantity',
        'discount_percent',
        'condition',
        'is_visible',
        'is_sold',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'float',
            'prices' => 'array',
            'author_ids' => 'array',
            'publisher_ids' => 'array',
            'pages' => 'integer',
            'stock_quantity' => 'integer',
            'publish_year' => 'integer',
            'edition_number' => 'integer',
            'discount_percent' => 'float',
            'has_cover' => 'boolean',
            'is_visible' => 'boolean',
            'is_sold' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Book $book) {
            $cover = trim((string) ($book->cover_image ?? ''));
            $thumb = trim((string) ($book->cover_image_thumb ?? ''));
            $book->has_cover = self::isRealCoverUrl($cover) || self::isRealCoverUrl($thumb);

            if ($book->condition === null || $book->condition === '') {
                $book->condition = 'new';
            }
            if ($book->is_visible === null) {
                $book->is_visible = true;
            }
            if ($book->is_sold === null) {
                $book->is_sold = false;
            }

            if ($book->condition === 'used' && (bool) $book->is_sold) {
                $book->stock_quantity = 0;
            }

            // Keep publisher_ids + publisher_id in sync (first id = primary for legacy filters).
            $pubIds = array_values(array_unique(array_filter(array_map(
                'strval',
                (array) ($book->publisher_ids ?? [])
            ))));
            if ($pubIds === [] && ! empty($book->publisher_id)) {
                $pubIds = [(string) $book->publisher_id];
            }
            $book->publisher_ids = $pubIds;
            $book->publisher_id = $pubIds[0] ?? null;

            $book->author_ids = array_values(array_unique(array_filter(array_map(
                'strval',
                (array) ($book->author_ids ?? [])
            ))));
        });

        static::saved(function (Book $book) {
            $authorIds = array_values(array_filter(array_map('intval', (array) ($book->author_ids ?? []))));
            $publisherIds = array_values(array_filter(array_map('intval', $book->publisherIdList())));
            $book->authors()->sync($authorIds);
            $book->publishers()->sync($publisherIds);
        });
    }

    /**
     * @return list<string>
     */
    public function publisherIdList(): array
    {
        $ids = array_values(array_unique(array_filter(array_map(
            'strval',
            (array) ($this->publisher_ids ?? [])
        ))));
        if ($ids === [] && ! empty($this->publisher_id)) {
            return [(string) $this->publisher_id];
        }

        return $ids;
    }

    public function hasPublisher(?string $publisherId): bool
    {
        if ($publisherId === null || $publisherId === '') {
            return false;
        }

        return in_array((string) $publisherId, $this->publisherIdList(), true);
    }

    /**
     * Returns true when the URL points to an actual cover image,
     * not a generic placeholder service.
     */
    private static function isRealCoverUrl(string $url): bool
    {
        if ($url === '') {
            return false;
        }

        $placeholders = [
            'via.placeholder.com',
            'placeholder.com',
            'placehold.co',
            'placehold.it',
            'placekitten.com',
            'dummyimage.com',
        ];

        $lower = strtolower($url);
        foreach ($placeholders as $host) {
            if (str_contains($lower, $host)) {
                return false;
            }
        }

        return true;
    }

    public function isUsed(): bool
    {
        return strtolower((string) ($this->condition ?? 'new')) === 'used';
    }

    public function isPurchasable(): bool
    {
        return ($this->is_visible ?? true)
            && ! ($this->is_sold ?? false)
            && (int) ($this->stock_quantity ?? 0) > 0;
    }

    public function authors(): BelongsToMany
    {
        return $this->belongsToMany(Author::class, 'author_book');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function publisher(): BelongsTo
    {
        return $this->belongsTo(Publisher::class);
    }

    public function publishers(): BelongsToMany
    {
        return $this->belongsToMany(Publisher::class, 'book_publisher');
    }

    protected function coverImage(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => PublicStorage::presentMediaUrl($value),
            set: fn (?string $value) => PublicStorage::persistMediaUrl($value),
        );
    }

    protected function coverImageThumb(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => PublicStorage::presentMediaUrl($value),
            set: fn (?string $value) => PublicStorage::persistMediaUrl($value),
        );
    }
}
