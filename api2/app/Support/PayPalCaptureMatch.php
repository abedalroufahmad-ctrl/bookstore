<?php

namespace App\Support;

final class PayPalCaptureMatch
{
    /**
     * @param  list<object{total?: mixed, currency_code?: mixed}|array<string, mixed>>  $orders
     */
    public static function matchesOrders(array $orders, ?float $capturedAmount, ?string $capturedCurrency): bool
    {
        if ($orders === [] || $capturedAmount === null || ! is_string($capturedCurrency) || $capturedCurrency === '') {
            return false;
        }

        $expectedCurrency = null;
        $expected = 0.0;
        foreach ($orders as $order) {
            $total = is_array($order) ? ($order['total'] ?? null) : ($order->total ?? null);
            $currency = strtoupper((string) (is_array($order)
                ? ($order['currency_code'] ?? '')
                : ($order->currency_code ?? '')));
            if ($currency === '') {
                $currency = strtoupper((string) config('paypal.currency', 'USD'));
            }
            if ($expectedCurrency !== null && $expectedCurrency !== $currency) {
                return false;
            }
            $expectedCurrency = $currency;
            $expected += (float) $total;
        }

        $expectedCurrency ??= strtoupper((string) config('paypal.currency', 'USD'));
        $expected = CurrencyAmount::round($expected, $expectedCurrency);
        $tolerance = 1 / (10 ** CurrencyAmount::precision($expectedCurrency));

        return strtoupper($capturedCurrency) === $expectedCurrency
            && abs($capturedAmount - $expected) < $tolerance;
    }
}
