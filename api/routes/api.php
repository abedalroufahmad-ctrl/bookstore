<?php

use App\Http\Controllers\Api\Admin\AdminOrderController;
use App\Http\Controllers\Api\Admin\AdvertisementController;
use App\Http\Controllers\Api\Admin\AuthorController;
use App\Http\Controllers\Api\Admin\BookController;
use App\Http\Controllers\Api\Admin\CategoryController;
use App\Http\Controllers\Api\Admin\CountryController;
use App\Http\Controllers\Api\Admin\CustomerController;
use App\Http\Controllers\Api\Admin\EmployeeController;
use App\Http\Controllers\Api\Admin\PosController;
use App\Http\Controllers\Api\Admin\PublisherController;
use App\Http\Controllers\Api\Admin\SettingController;
use App\Http\Controllers\Api\Admin\AnalyzeCoverController;
use App\Http\Controllers\Api\Admin\UploadAuthorPhotoController;
use App\Http\Controllers\Api\Admin\UploadCoverController;
use App\Http\Controllers\Api\Admin\WarehouseController;
use App\Http\Controllers\Api\CartController;
use App\Http\Controllers\Api\CustomerAuthController;
use App\Http\Controllers\Api\EmployeeAuthController;
use App\Http\Controllers\Api\EmployeeOrderController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\PayPalController;
use App\Http\Controllers\Api\StripeController;
use App\Http\Controllers\Api\PublicAuthorController;
use App\Http\Controllers\Api\PublicBookController;
use App\Http\Controllers\Api\PublicCategoryController;
use App\Http\Controllers\Api\PublicPublisherController;
use App\Http\Controllers\Api\PublicWarehouseController;
use App\Http\Controllers\Api\WebhookController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:api')->prefix('v1')->group(function () {
    // Payment webhooks (no auth; signature verified in controller — fail closed)
    Route::post('webhooks/stripe', [WebhookController::class, 'stripe']);
    Route::post('webhooks/paypal', [WebhookController::class, 'paypal']);

    Route::get('paypal/complete', [PayPalController::class, 'complete']);

    // Public Catalog (no auth)
    Route::get('books', [PublicBookController::class, 'index']);
    Route::get('books/{id}', [PublicBookController::class, 'show']);
    Route::get('categories', [PublicCategoryController::class, 'index']);
    Route::get('categories/{id}', [PublicCategoryController::class, 'show']);
    Route::get('warehouses', [PublicWarehouseController::class, 'index']);
    Route::get('warehouses/{id}', [PublicWarehouseController::class, 'show']);
    Route::get('publishers', [PublicPublisherController::class, 'index']);
    Route::get('publishers/{id}', [PublicPublisherController::class, 'show']);
    Route::get('authors', [PublicAuthorController::class, 'index']);
    Route::get('authors/{id}', [PublicAuthorController::class, 'show']);
    Route::get('settings', [SettingController::class, 'publicIndex']);
    Route::get('advertisements', [AdvertisementController::class, 'publicIndex']);

    /** Isolates validation/DB issues from FormRequest (remove after deploy is stable). */
    Route::post('customers/validate-ping', function (\Illuminate\Http\Request $request) {
        try {
            $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
                'name' => ['sometimes', 'string'],
                'email' => ['sometimes', 'email', 'unique:customers,email'],
            ]);
            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => $validator->errors()->first(),
                    'data' => ['errors' => $validator->errors()],
                ], 422);
            }

            return response()->json([
                'success' => true,
                'message' => 'Validation stack OK',
                'data' => [
                    'customer_count' => \App\Models\Customer::query()->count(),
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'validate-ping failed',
                'data' => [
                    'exception' => $e::class,
                    'detail' => $e->getMessage(),
                ],
            ], 500);
        }
    });

    /** Deployment health: MongoDB, JWT, PHP extensions (no secrets). */
    Route::get('system-check', function () {
        $checks = [
            'database' => false,
            'customers_collection' => false,
            'employees_collection' => false,
            'customer_rows' => null,
            'jwt_secret_configured' => filled(config('jwt.secret')),
            'openssl' => extension_loaded('openssl'),
            'mbstring' => extension_loaded('mbstring'),
            'storage_writable' => is_writable(storage_path('framework')),
        ];

        try {
            $db = \Illuminate\Support\Facades\DB::connection('mongodb')->getMongoDB();
            $db->command(['ping' => 1]);
            $checks['database'] = true;
            $names = [];
            foreach ($db->listCollections() as $info) {
                $names[] = $info->getName();
            }
            $checks['customers_collection'] = in_array('customers', $names, true);
            $checks['employees_collection'] = in_array('employees', $names, true);
            if ($checks['customers_collection']) {
                $checks['customer_rows'] = (int) \App\Models\Customer::query()->count();
            }
        } catch (\Throwable) {
            $checks['database'] = false;
        }

        $healthy = $checks['database']
            && $checks['customers_collection']
            && $checks['jwt_secret_configured']
            && $checks['openssl'];

        return response()->json([
            'success' => $healthy,
            'message' => $healthy ? 'OK' : 'One or more checks failed.',
            'data' => $checks,
        ], $healthy ? 200 : 503);
    });

    // Admin Management — role-split (never grant full admin to shipping/review/accounting alone)
    Route::prefix('admin')->middleware(['auth:employee', 'restrict.warehouse_manager', 'restrict.publisher_manager', 'restrict.direct_sales'])->group(function () {
        // Catalog: managers + publisher managers + warehouse managers (scoped by restrict middleware)
        Route::middleware('role:manager,publisher_manager,warehouse_manager')->group(function () {
            Route::post('upload-cover', UploadCoverController::class);
            Route::post('analyze-cover', AnalyzeCoverController::class)->middleware('throttle:heavy');
            Route::post('upload-author-photo', UploadAuthorPhotoController::class);

            Route::get('books', [BookController::class, 'index']);
            Route::post('books', [BookController::class, 'store']);
            Route::post('books/import', [BookController::class, 'import'])->middleware('throttle:heavy');
            Route::post('books/bulk-delete', [BookController::class, 'bulkDestroy']);
            Route::get('books/{id}', [BookController::class, 'show']);
            Route::put('books/{id}', [BookController::class, 'update']);
            Route::delete('books/{id}', [BookController::class, 'destroy']);

            Route::get('authors', [AuthorController::class, 'index']);
            Route::post('authors', [AuthorController::class, 'store']);
            Route::get('authors/{id}', [AuthorController::class, 'show']);
            Route::put('authors/{id}', [AuthorController::class, 'update']);
            Route::delete('authors/{id}', [AuthorController::class, 'destroy']);

            Route::get('categories', [CategoryController::class, 'index']);
            Route::get('categories/{id}', [CategoryController::class, 'show']);

            Route::get('publishers', [PublisherController::class, 'index']);
            Route::get('publishers/{id}', [PublisherController::class, 'show']);
            Route::get('publishers/{id}/settings', [PublisherController::class, 'getSettings']);
            Route::put('publishers/{id}/settings', [PublisherController::class, 'updateSettings']);
            Route::get('publishers/{id}/commission-account', [PublisherController::class, 'commissionAccount']);
            Route::get('publishers/{id}/order-totals', [PublisherController::class, 'orderTotals']);
            Route::post('publishers/{id}/commission-settlements', [PublisherController::class, 'storeCommissionSettlement']);
        });

        // Warehouses: read-only for order-management roles
        Route::middleware('role:manager,publisher_manager,warehouse_manager,shipping,accounting,direct_sales')->group(function () {
            Route::get('warehouses', [WarehouseController::class, 'index']);
            Route::get('warehouses/{id}', [WarehouseController::class, 'show']);
        });

        // Shared warehouse + settings update
        Route::middleware('role:manager,publisher_manager,warehouse_manager')->group(function () {
            Route::put('warehouses/{id}', [WarehouseController::class, 'update']);
            Route::get('settings', [SettingController::class, 'index']);
        });

        // Categories write + publishers CRUD + warehouse create/delete: managers only
        Route::middleware('role:manager')->group(function () {
            Route::get('settings/order-totals', [SettingController::class, 'orderTotals']);
            Route::post('categories', [CategoryController::class, 'store']);
            Route::put('categories/{id}', [CategoryController::class, 'update']);
            Route::delete('categories/{id}', [CategoryController::class, 'destroy']);

            Route::post('publishers', [PublisherController::class, 'store']);
            Route::put('publishers/{id}', [PublisherController::class, 'update']);
            Route::delete('publishers/{id}', [PublisherController::class, 'destroy']);

            Route::post('warehouses', [WarehouseController::class, 'store']);
            Route::delete('warehouses/{id}', [WarehouseController::class, 'destroy']);

            Route::get('customers', [CustomerController::class, 'index']);
            Route::get('customers/{id}', [CustomerController::class, 'show']);
            Route::put('customers/{id}', [CustomerController::class, 'update']);
            Route::delete('customers/{id}', [CustomerController::class, 'destroy']);
            Route::post('customers/{id}/convert-to-employee', [CustomerController::class, 'convertToEmployee']);

            Route::put('settings', [SettingController::class, 'update']);

            Route::get('advertisements', [AdvertisementController::class, 'index']);
            Route::post('advertisements', [AdvertisementController::class, 'store']);
            Route::post('advertisements/image', [AdvertisementController::class, 'uploadImage']);
            Route::put('advertisements/order', [AdvertisementController::class, 'reorder']);
            Route::put('advertisements/{id}', [AdvertisementController::class, 'update']);
            Route::delete('advertisements/{id}', [AdvertisementController::class, 'destroy']);

            Route::get('countries', [CountryController::class, 'index']);
            Route::post('countries/sync-from-network', [CountryController::class, 'syncFromNetwork'])->middleware('throttle:heavy');
            Route::post('countries/sync-cities-from-dataset', [CountryController::class, 'syncCitiesFromDataset'])->middleware('throttle:heavy');
            Route::get('countries/{id}', [CountryController::class, 'show']);
        });

        // Employees: read-only for order-management roles so they can assign orders
        Route::middleware('role:manager,warehouse_manager,publisher_manager,shipping,accounting')->group(function () {
            Route::get('employees', [EmployeeController::class, 'index']);
            Route::get('employees/{id}', [EmployeeController::class, 'show']);
        });

        // Employees: write operations for managers
        Route::middleware('role:manager,warehouse_manager,publisher_manager')->group(function () {
            Route::post('employees', [EmployeeController::class, 'store']);
            Route::put('employees/{id}', [EmployeeController::class, 'update']);
            Route::delete('employees/{id}', [EmployeeController::class, 'destroy']);
        });

        // POS: walk-in invoices (optional customer name). Direct sales is limited to assigned warehouses.
        Route::middleware('role:manager,publisher_manager,warehouse_manager,direct_sales')->group(function () {
            Route::get('pos/books', [PosController::class, 'books']);
            Route::post('pos/invoices', [PosController::class, 'createInvoice']);
            Route::get('pos/invoices', [PosController::class, 'index']);
            Route::get('pos/invoices/{id}', [PosController::class, 'show']);
            Route::get('pos/reports', [PosController::class, 'reports']);
        });

        // Orders: order-management roles only
        Route::middleware('role:manager,publisher_manager,shipping,accounting,warehouse_manager')->group(function () {
            Route::get('orders', [AdminOrderController::class, 'index']);
            Route::post('orders/bulk-delete', [AdminOrderController::class, 'bulkDestroy']);
            Route::get('orders/{id}', [AdminOrderController::class, 'show']);
            Route::patch('orders/{id}/status', [AdminOrderController::class, 'updateStatus']);
            Route::post('orders/{id}/warehouse-quote', [AdminOrderController::class, 'submitWarehouseQuote']);
            Route::post('orders/{id}/assign', [AdminOrderController::class, 'assign']);
            Route::delete('orders/{id}', [AdminOrderController::class, 'destroy']);
        });
    });

    // Employee Auth
    Route::prefix('employees')->group(function () {
        Route::post('login', [EmployeeAuthController::class, 'login'])->middleware('throttle:login');

        Route::middleware(['auth:employee'])->group(function () {
            Route::post('logout', [EmployeeAuthController::class, 'logout']);
            Route::post('refresh', [EmployeeAuthController::class, 'refresh'])->middleware('throttle:30,1');
            Route::get('me', [EmployeeAuthController::class, 'me']);

            Route::middleware('role:manager,shipping,accounting,warehouse_manager')->group(function () {
                Route::get('orders', [EmployeeOrderController::class, 'index']);
                Route::get('orders/{id}', [EmployeeOrderController::class, 'show']);
                Route::patch('orders/{id}/status', [EmployeeOrderController::class, 'updateStatus']);
                Route::post('orders/{id}/warehouse-quote', [EmployeeOrderController::class, 'submitWarehouseQuote']);
            });
        });
    });

    // Customer Auth
    Route::prefix('customers')->group(function () {
        Route::post('register', [CustomerAuthController::class, 'register'])->middleware('throttle:30,1');
        Route::post('login', [CustomerAuthController::class, 'login'])->middleware('throttle:login');

        Route::middleware(['auth:customer'])->group(function () {
            Route::post('logout', [CustomerAuthController::class, 'logout']);
            Route::post('refresh', [CustomerAuthController::class, 'refresh'])->middleware('throttle:30,1');
            Route::get('me', [CustomerAuthController::class, 'me']);
            Route::put('profile', [CustomerAuthController::class, 'updateProfile']);

            Route::get('cart', [CartController::class, 'show']);
            Route::post('cart/items', [CartController::class, 'addItem']);
            Route::delete('cart/items/{bookId}', [CartController::class, 'removeItem']);
            Route::patch('cart/items/{bookId}', [CartController::class, 'updateItem']);

            Route::post('orders/checkout', [OrderController::class, 'checkout'])->middleware('throttle:30,1');
            Route::post('orders/paypal/start', [PayPalController::class, 'start'])->middleware('throttle:30,1');
            Route::post('orders/{id}/paypal/simulate', [PayPalController::class, 'simulateSandboxPayment'])->middleware('throttle:30,1');
            Route::post('orders/{id}/stripe/start', [StripeController::class, 'start'])->middleware('throttle:30,1');
            Route::post('orders/{id}/stripe/verify', [StripeController::class, 'verify'])->middleware('throttle:30,1');
            Route::get('orders', [OrderController::class, 'index']);
            Route::post('orders/{id}/confirm-quote', [OrderController::class, 'confirmQuote']);
            Route::get('orders/{id}', [OrderController::class, 'show']);
            Route::patch('orders/{id}/status', [OrderController::class, 'updateStatus']);
        });
    });
});
