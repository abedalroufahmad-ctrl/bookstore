<?php

namespace App\Domain\Cart;

/**
 * The publisher does not sell this book in the requested currency.
 * Checkout catches it per warehouse and reprices in the publisher currency.
 */
class CurrencyNotOfferedException extends \InvalidArgumentException
{
    public function __construct(public readonly string $currencyCode)
    {
        parent::__construct("This book is not offered in {$currencyCode}.");
    }
}
