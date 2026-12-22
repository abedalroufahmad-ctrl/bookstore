<?php

namespace Tests\Feature;

use App\Models\Author;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\Publisher;
use App\Models\Warehouse;
use Illuminate\Support\Facades\Hash;

class HighSeverityAuthorizationTest extends MongoFeatureTestCase
{
    public function test_refreshed_customer_token_cannot_use_employee_routes(): void
    {
        $customer = new Customer([
            'name' => 'Buyer',
            'email' => 'buyer@shop.test',
            'password' => 'secret123',
        ]);
        $customer->id = 1;
        $customer->save();

        $employee = new Employee([
            'name' => 'Admin',
            'email' => 'admin@staff.test',
            'password' => 'secret123',
            'role' => 'manager',
        ]);
        $employee->id = 1;
        $employee->save();

        $login = $this->postJson('/api/v1/customers/login', [
            'email' => 'buyer@shop.test',
            'password' => 'secret123',
        ])->assertOk();

        $token = (string) $login->json('data.token');
        $refresh = $this->postJson('/api/v1/customers/refresh', [], [
            'Authorization' => 'Bearer '.$token,
            'Accept' => 'application/json',
        ])->assertOk();

        $refreshed = (string) $refresh->json('data.token');
        $this->getJson('/api/v1/customers/me', [
            'Authorization' => 'Bearer '.$refreshed,
        ])->assertOk();

        $this->getJson('/api/v1/employees/me', [
            'Authorization' => 'Bearer '.$refreshed,
        ])->assertUnauthorized();

        $this->assertSame('1', (string) $customer->getKey());
        $this->assertSame('1', (string) $employee->getKey());
    }

    public function test_warehouse_manager_cannot_change_peer_manager_password(): void
    {
        $warehouse = Warehouse::create(['name' => 'North']);
        $manager = Employee::create([
            'name' => 'WM One',
            'email' => 'wm1@staff.test',
            'password' => 'secret123',
            'role' => 'warehouse_manager',
            'warehouse_id' => (string) $warehouse->getKey(),
            'warehouse_ids' => [(string) $warehouse->getKey()],
        ]);
        $peer = Employee::create([
            'name' => 'WM Two',
            'email' => 'wm2@staff.test',
            'password' => 'secret123',
            'role' => 'warehouse_manager',
            'warehouse_id' => (string) $warehouse->getKey(),
            'warehouse_ids' => [(string) $warehouse->getKey()],
        ]);

        $this->putJson('/api/v1/admin/employees/'.$peer->getKey(), [
            'password' => 'changed123',
            'password_confirmation' => 'changed123',
        ], $this->employeeHeaders($manager))->assertForbidden();

        $this->assertTrue(Hash::check('secret123', $peer->fresh()->password));
    }

    public function test_warehouse_manager_can_update_staff_in_own_warehouse(): void
    {
        $warehouse = Warehouse::create(['name' => 'North']);
        $manager = Employee::create([
            'name' => 'WM One',
            'email' => 'wm1@staff.test',
            'password' => 'secret123',
            'role' => 'warehouse_manager',
            'warehouse_id' => (string) $warehouse->getKey(),
            'warehouse_ids' => [(string) $warehouse->getKey()],
        ]);
        $staff = Employee::create([
            'name' => 'Shipper',
            'email' => 'ship@staff.test',
            'password' => 'secret123',
            'role' => 'shipping',
            'warehouse_id' => (string) $warehouse->getKey(),
        ]);

        $this->putJson('/api/v1/admin/employees/'.$staff->getKey(), [
            'name' => 'Shipper Updated',
        ], $this->employeeHeaders($manager))->assertOk();

        $this->assertSame('Shipper Updated', $staff->fresh()->name);
    }

    public function test_publisher_manager_cannot_create_book_in_foreign_warehouse(): void
    {
        $publisher = Publisher::create(['name' => 'Own Press']);
        $other = Publisher::create(['name' => 'Other Press']);
        $ownWarehouse = Warehouse::create([
            'name' => 'Own WH',
            'publisher_id' => (string) $publisher->getKey(),
        ]);
        $foreignWarehouse = Warehouse::create([
            'name' => 'Foreign WH',
            'publisher_id' => (string) $other->getKey(),
        ]);
        $manager = Employee::create([
            'name' => 'PM',
            'email' => 'pm@staff.test',
            'password' => 'secret123',
            'role' => 'publisher_manager',
            'publisher_id' => (string) $publisher->getKey(),
        ]);
        $author = Author::create(['name' => 'Author']);
        $category = Category::create([
            'dewey_code' => '800',
            'subject_title_en' => 'Literature',
            'subject_title_ar' => 'أدب',
        ]);

        $payload = [
            'title' => 'Scoped Book',
            'author_ids' => [(string) $author->getKey()],
            'category_id' => (string) $category->getKey(),
            'isbn' => '9780000000001',
            'price' => 12,
            'stock_quantity' => 3,
            'warehouse_ids' => [(string) $foreignWarehouse->getKey()],
        ];

        $this->postJson('/api/v1/admin/books', $payload, $this->employeeHeaders($manager))
            ->assertForbidden();

        $payload['warehouse_ids'] = [(string) $ownWarehouse->getKey()];
        $payload['isbn'] = '9780000000002';
        $this->postJson('/api/v1/admin/books', $payload, $this->employeeHeaders($manager))
            ->assertCreated();
    }
}
