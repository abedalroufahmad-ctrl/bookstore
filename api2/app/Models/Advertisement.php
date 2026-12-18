<?php

namespace App\Models;

use App\Models\Concerns\PresentsDocumentId;
use App\Support\PublicStorage;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Advertisement extends Model
{
    use PresentsDocumentId;

    protected $fillable = [
        'kind',
        'eyebrow',
        'eyebrow_en',
        'title',
        'title_en',
        'description',
        'description_en',
        'bullets',
        'bullets_en',
        'cta_label',
        'cta_label_en',
        'link_url',
        'book_id',
        'image',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'bullets' => 'array',
            'bullets_en' => 'array',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    protected function image(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => PublicStorage::presentMediaUrl($value),
            set: fn (?string $value) => PublicStorage::persistMediaUrl($value),
        );
    }
}
