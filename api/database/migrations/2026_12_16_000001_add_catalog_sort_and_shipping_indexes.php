<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Public catalog filters is_visible, is_sold, has_cover, and stock, then sorts
 * by created_at and _id. Shipping assignment looks up role plus warehouse ids.
 */
return new class extends Migration
{
    protected $connection = 'mongodb';

    public function up(): void
    {
        Schema::connection('mongodb')->table('books', function ($collection) {
            $collection->index(
                [
                    'is_visible' => 1,
                    'is_sold' => 1,
                    'has_cover' => 1,
                    'stock_quantity' => 1,
                    'created_at' => -1,
                    '_id' => -1,
                ],
                'books_public_catalog_sort_idx'
            );
        });

        Schema::connection('mongodb')->table('employees', function ($collection) {
            $collection->index(
                ['role' => 1, 'warehouse_ids' => 1],
                'employees_role_warehouses_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::connection('mongodb')->table('books', function ($collection) {
            $collection->dropIndex('books_public_catalog_sort_idx');
        });

        Schema::connection('mongodb')->table('employees', function ($collection) {
            $collection->dropIndex('employees_role_warehouses_idx');
        });
    }
};
