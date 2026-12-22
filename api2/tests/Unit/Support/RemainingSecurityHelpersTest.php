<?php

namespace Tests\Unit\Support;

use App\Support\AdvertisementLink;
use App\Support\DarfikrCoverUrl;
use App\Support\PayPalCaptureMatch;
use Tests\TestCase;

class RemainingSecurityHelpersTest extends TestCase
{
    public function test_advertisement_links_allow_https_and_site_paths_only(): void
    {
        $this->assertTrue(AdvertisementLink::isAllowed(null));
        $this->assertTrue(AdvertisementLink::isAllowed(''));
        $this->assertTrue(AdvertisementLink::isAllowed('/books/12'));
        $this->assertTrue(AdvertisementLink::isAllowed('https://example.com/sale'));
        $this->assertTrue(AdvertisementLink::isAllowed('http://localhost:5173/books/1'));
        $this->assertFalse(AdvertisementLink::isAllowed('javascript:alert(1)'));
        $this->assertFalse(AdvertisementLink::isAllowed('//evil.example/path'));
        $this->assertFalse(AdvertisementLink::isAllowed('data:text/html,hi'));
        $this->assertFalse(AdvertisementLink::isAllowed('books/12'));
    }

    public function test_cover_fetch_rejects_hosts_outside_darfikr(): void
    {
        $this->assertNull(DarfikrCoverUrl::normalizeFetchUrl('https://example.com/cover.jpg'));
        $this->assertNull(DarfikrCoverUrl::normalizeFetchUrl('http://127.0.0.1/cover.jpg'));
        $this->assertNull(DarfikrCoverUrl::normalizeFetchUrl('https://darfikr.com.evil.test/cover.jpg'));
        $this->assertNull(DarfikrCoverUrl::normalizeFetchUrl('file:///etc/passwd'));
    }

    public function test_paypal_capture_must_match_order_total_and_currency(): void
    {
        $orders = [
            (object) ['total' => 10.50, 'currency_code' => 'USD'],
            (object) ['total' => 4.50, 'currency_code' => 'USD'],
        ];

        $this->assertTrue(PayPalCaptureMatch::matchesOrders($orders, 15.00, 'USD'));
        $this->assertFalse(PayPalCaptureMatch::matchesOrders($orders, 14.00, 'USD'));
        $this->assertFalse(PayPalCaptureMatch::matchesOrders($orders, 15.00, 'EUR'));
        $this->assertFalse(PayPalCaptureMatch::matchesOrders($orders, null, 'USD'));
    }
}
