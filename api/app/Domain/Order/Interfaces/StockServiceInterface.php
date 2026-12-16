<?php

namespace App\Domain\Order\Interfaces;

interface StockServiceInterface
{
    /**
     * Validate stock availability without mutating quantities.
     */
    public function validateAvailability(array $items): void;

    /**
     * Validate stock availability and deduct quantities. Throws on insufficient stock.
     *
     * @param  array<string, \App\Models\Book>|null  $knownBooks  Books already loaded by the caller, keyed by id.
     */
    public function validateAndDeduct(array $items, ?array $knownBooks = null): void;

    /**
     * Restore stock quantities (e.g. on order cancellation).
     */
    public function restore(array $items): void;
}
