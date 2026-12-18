<?php

namespace App\Models;

use App\Models\Concerns\AcceptsNativeJson;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Cart contains items as array of: [{book_id, quantity, price}]
 */
class Cart extends Model
{
    use AcceptsNativeJson;

    protected $connection = 'mongodb';

    protected $table = 'carts';

    protected $fillable = [
        'customer_id',
        'items',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'items' => 'array',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
