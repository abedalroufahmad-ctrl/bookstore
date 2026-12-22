<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Employee;
use App\Models\Order;
use App\Models\Publisher;
use App\Models\Warehouse;
use App\Services\PayPalService;
use Database\Seeders\EmployeeSeeder;
use Illuminate\Support\Facades\Hash;

class RemainingSecurityFixesTest extends MongoFeatureTestCase
{
    public function test_publisher_manager_cannot_change_peer_password(): void
    {
        $publisher = Publisher::create(['name' => 'Own Press']);
        $manager = Employee::create([
            'name' => 'PM One',
            'email' => 'pm1@staff.test',
            'password' => 'secret123',
            'role' => 'publisher_manager',
            'publisher_id' => (string) $publisher->getKey(),
        ]);
        $peer = Employee::create([
            'name' => 'PM Two',
            'email' => 'pm2@staff.test',
            'password' => 'secret123',
            'role' => 'publisher_manager',
            'publisher_id' => (string) $publisher->getKey(),
        ]);

        $this->putJson('/api/v1/admin/employees/'.$peer->getKey(), [
            'password' => 'changed123',
            'password_confirmation' => 'changed123',
        ], $this->employeeHeaders($manager))->assertForbidden();

        $this->assertTrue(Hash::check('secret123', $peer->fresh()->password));

        $this->putJson('/api/v1/admin/employees/'.$manager->getKey(), [
            'password' => 'changed123',
            'password_confirmation' => 'changed123',
        ], $this->employeeHeaders($manager))->assertOk();

        $this->assertTrue(Hash::check('changed123', $manager->fresh()->password));
    }

    public function test_public_diagnostic_routes_are_removed(): void
    {
        $this->getJson('/api/v1/system-check')->assertNotFound();
        $this->postJson('/api/v1/customers/validate-ping', [
            'email' => 'probe@shop.test',
        ])->assertNotFound();
    }

    public function test_advertisement_rejects_unsafe_links(): void
    {
        $manager = Employee::create([
            'name' => 'Admin',
            'email' => 'ads@staff.test',
            'password' => 'secret123',
            'role' => 'manager',
        ]);
        $headers = $this->employeeHeaders($manager);

        $this->postJson('/api/v1/admin/advertisements', [
            'kind' => 'news',
            'title' => 'Unsafe',
            'link_url' => 'javascript:alert(1)',
        ], $headers)->assertUnprocessable();

        $this->postJson('/api/v1/admin/advertisements', [
            'kind' => 'news',
            'title' => 'Safe path',
            'link_url' => '/books/1',
        ], $headers)->assertCreated();

        $this->postJson('/api/v1/admin/advertisements', [
            'kind' => 'service',
            'title' => 'Safe https',
            'link_url' => 'https://example.com/offer',
        ], $headers)->assertCreated();
    }

    public function test_production_refuses_sandbox_simulation_and_seed_accounts(): void
    {
        $this->app['env'] = 'production';
        config(['app.debug' => true]);
        $this->assertSame('live', app(PayPalService::class)->mode());

        $warehouse = Warehouse::create(['name' => 'Main']);
        $customer = Customer::create([
            'name' => 'Buyer',
            'email' => 'sim@shop.test',
            'password' => 'secret123',
        ]);
        $order = Order::create([
            'customer_id' => (string) $customer->getKey(),
            'warehouse_id' => (string) $warehouse->getKey(),
            'status' => 'awaiting_customer_confirmation',
            'payment_method' => 'paypal',
            'payment_status' => 'pending',
            'total' => 12,
            'currency_code' => 'USD',
            'items' => [],
        ]);

        $login = $this->postJson('/api/v1/customers/login', [
            'email' => 'sim@shop.test',
            'password' => 'secret123',
        ])->assertOk();
        $token = (string) $login->json('data.token');
        $this->postJson('/api/v1/customers/orders/'.$order->getKey().'/paypal/simulate', [], [
            'Authorization' => 'Bearer '.$token,
            'Accept' => 'application/json',
        ])->assertForbidden();

        $this->expectException(\RuntimeException::class);
        (new EmployeeSeeder)->run();
    }
}
