<?php

namespace App\Models;

use App\Models\Concerns\BustsCatalogCache;
use App\Models\Concerns\PresentsDocumentId;
use App\Support\PublicStorage;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Author extends Model
{
    use PresentsDocumentId;

    use BustsCatalogCache;

    protected $table = 'authors';

    protected $fillable = [
        'name',
        'biography',
        'date_of_birth',
        'date_of_death',
        'photo',
    ];

    public function books(): BelongsToMany
    {
        return $this->belongsToMany(Book::class, 'author_book');
    }

    protected function photo(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => PublicStorage::presentMediaUrl($value),
            set: fn (?string $value) => PublicStorage::persistMediaUrl($value),
        );
    }
}
