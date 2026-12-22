<?php

namespace App\Http\Controllers\Api\Admin;

use App\Domain\Auth\Enums\UserRole;
use App\Http\Controllers\Api\BaseApiController;
use App\Http\Requests\Admin\BookStoreRequest;
use App\Http\Requests\Admin\BookUpdateRequest;
use App\Http\Requests\Admin\BulkDeleteBooksRequest;
use App\Infrastructure\Services\BookService;
use App\Models\Publisher;
use App\Models\Warehouse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BookController extends BaseApiController
{
    public function __construct(
        protected BookService $bookService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $employee = auth('employee')->user();
        $filters = [];
        if ($request->filled('search')) {
            $filters['search'] = $request->get('search');
        }
        if ($request->filled('category_id')) {
            $filters['category_id'] = $request->get('category_id');
        }
        if ($request->filled('warehouse_id')) {
            $filters['warehouse_id'] = $request->get('warehouse_id');
        }
        if ($request->filled('min_price')) {
            $filters['min_price'] = $request->get('min_price');
        }
        if ($request->filled('max_price')) {
            $filters['max_price'] = $request->get('max_price');
        }
        if ($request->has('in_stock')) {
            $filters['in_stock'] = $request->boolean('in_stock');
        }
        if ($request->boolean('no_cover')) {
            $filters['no_cover'] = true;
        }
        if ($request->filled('condition') && is_string($request->get('condition'))) {
            $condition = strtolower(trim($request->get('condition')));
            if (in_array($condition, ['new', 'used'], true)) {
                $filters['condition'] = $condition;
            }
        }
        if ($request->has('is_visible')) {
            $filters['is_visible'] = $request->boolean('is_visible');
        }
        if ($request->has('is_sold')) {
            $filters['is_sold'] = $request->boolean('is_sold');
        }
        if ($employee && UserRole::isLimitedToAssignedWarehouses($employee->role)) {
            $managedIds = $employee->getManagedWarehouseIds();
            if (empty($managedIds)) {
                $filters['warehouse_ids'] = ['__none__'];
            } else {
                $filters['warehouse_ids'] = $managedIds;
            }
        }
        if ($employee && UserRole::isPublisherScoped($employee->role)) {
            $filters['publisher_id'] = $employee->getManagedPublisherId() ?? '__none__';
        }
        $perPage = min((int) $request->get('per_page', 32), 100);

        $books = $this->bookService->getAll($filters, $perPage);

        return $this->successResponse($books);
    }

    public function store(BookStoreRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data = $this->normalizePublisherPayload($data);

        // Publisher managers can only create books under their own publisher.
        $employee = auth('employee')->user();
        if ($employee && UserRole::isPublisherScoped($employee->role)) {
            $publisherId = $employee->getManagedPublisherId();
            if (! $publisherId) {
                return $this->errorResponse('Forbidden. You are not assigned to a publisher.', 403);
            }
            $data['publisher_id'] = $publisherId;
            $data['publisher_ids'] = [$publisherId];
        }
        $warehouseIds = array_values(array_unique(array_filter(array_map(
            'strval',
            (array) ($data['warehouse_ids'] ?? [($data['warehouse_id'] ?? null)])
        ))));
        unset($data['warehouse_ids']);

        if ($warehouseIds === []) {
            return $this->errorResponse('At least one warehouse is required.', 422);
        }

        if ($denied = $this->denyUnmanagedWarehouses($employee, $warehouseIds)) {
            return $denied;
        }

        if ($priceError = $this->validateBookPrices($data)) {
            return $priceError;
        }

        $created = [];
        foreach ($warehouseIds as $warehouseId) {
            $payload = $data;
            $payload['warehouse_id'] = $warehouseId;
            $book = $this->bookService->create($payload);
            $created[] = $this->bookService->getById((string) $book->getKey());
        }

        $first = $created[0] ?? null;
        $message = count($created) > 1
            ? 'Book created in '.count($created).' warehouses'
            : 'Book created';

        return $this->successResponse([
            'book' => $first,
            'books' => $created,
            'created_count' => count($created),
        ], $message, 201);
    }

    public function import(Request $request): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,ods,csv', 'max:20480'],
            'warehouse_id' => ['required', 'string'],
            'skip_cover' => ['nullable', 'boolean'],
        ]);

        $employee = auth('employee')->user();
        if ($employee && UserRole::isPublisherScoped($employee->role)) {
            $publisherId = $employee->getManagedPublisherId();
            if (! $publisherId) {
                return $this->errorResponse('Forbidden. You are not assigned to a publisher.', 403);
            }
        }

        $warehouseId = (string) $request->input('warehouse_id');
        if ($denied = $this->denyUnmanagedWarehouses($employee, [$warehouseId])) {
            return $denied;
        }

        $file = $request->file('file');
        $path = $file->getRealPath();
        if (! $path) {
            return $this->errorResponse('Could not read uploaded file.', 422);
        }

        $importer = app(\App\Infrastructure\Services\BookImportService::class);
        $result = $importer->importFromFile(
            $path,
            (string) $request->input('warehouse_id'),
            [
                'skip_cover' => $request->boolean('skip_cover', true),
                'publisher_id' => ($employee && UserRole::isPublisherScoped($employee->role))
                    ? $employee->getManagedPublisherId()
                    : null,
            ]
        );

        return $this->successResponse($result, 'Import completed');
    }

    public function show(string $id): JsonResponse
    {
        $book = $this->bookService->getById($id);

        if (! $book) {
            return $this->errorResponse('Book not found', 404);
        }

        $employee = auth('employee')->user();
        if ($employee && UserRole::isPublisherScoped($employee->role)
            && ! $book->hasPublisher($employee->getManagedPublisherId())) {
            return $this->errorResponse('Forbidden. You can only access your publisher\'s books.', 403);
        }
        if ($denied = $this->denyUnmanagedBookWarehouse($employee, $book)) {
            return $denied;
        }

        $book->loadMissing(['authors', 'publisher', 'publishers']);

        return $this->successResponse($book);
    }

    public function update(BookUpdateRequest $request, string $id): JsonResponse
    {
        $data = $request->validated();
        if (array_key_exists('publisher_ids', $data) || array_key_exists('publisher_id', $data)) {
            $data = $this->normalizePublisherPayload($data);
        }

        $employee = auth('employee')->user();
        $existing = $this->bookService->getById($id);
        if (! $existing) {
            return $this->errorResponse('Book not found', 404);
        }

        if ($employee && UserRole::isPublisherScoped($employee->role)) {
            if (! $existing->hasPublisher($employee->getManagedPublisherId())) {
                return $this->errorResponse('Forbidden. You can only update your publisher\'s books.', 403);
            }
            // Keep the book under this publisher (may keep co-publishers already on the book).
            $managed = $employee->getManagedPublisherId();
            $ids = $existing->publisherIdList();
            if ($managed && ! in_array($managed, $ids, true)) {
                $ids[] = $managed;
            }
            $data['publisher_ids'] = $ids !== [] ? $ids : ($managed ? [$managed] : []);
            $data['publisher_id'] = $managed;
        }
        if ($priceError = $this->validateBookPrices($data, (string) ($existing->publisher_id ?? ''))) {
            return $priceError;
        }
        if ($denied = $this->denyUnmanagedBookWarehouse($employee, $existing)) {
            return $denied;
        }

        $warehouseIds = null;
        if (array_key_exists('warehouse_ids', $data)) {
            $warehouseIds = array_values(array_unique(array_filter(array_map('strval', (array) $data['warehouse_ids']))));
            unset($data['warehouse_ids']);

            if ($denied = $this->denyUnmanagedWarehouses($employee, $warehouseIds)) {
                return $denied;
            }

            $currentWarehouseId = (string) ($existing->warehouse_id ?? '');
            if ($warehouseIds !== [] && ! in_array($currentWarehouseId, $warehouseIds, true)) {
                $data['warehouse_id'] = $warehouseIds[0];
            } elseif (! array_key_exists('warehouse_id', $data)) {
                // Keep this listing on its current warehouse.
                unset($data['warehouse_id']);
            }
        }

        if (array_key_exists('warehouse_id', $data)) {
            if ($denied = $this->denyUnmanagedWarehouses($employee, [(string) $data['warehouse_id']])) {
                return $denied;
            }
        }

        $book = $this->bookService->update($id, $data);

        if (! $book) {
            return $this->errorResponse('Book not found', 404);
        }

        $createdExtras = [];
        if (is_array($warehouseIds) && $warehouseIds !== []) {
            $isbn = (string) ($book->isbn ?? '');
            $basePayload = [
                'title' => $book->title,
                'author_ids' => $book->author_ids ?? [],
                'category_id' => $book->category_id,
                'size' => $book->size,
                'weight' => $book->weight,
                'cover_image' => $book->cover_image,
                'cover_image_thumb' => $book->cover_image_thumb,
                'description' => $book->description,
                'price' => $book->price,
                'prices' => $book->prices,
                'pages' => $book->pages,
                'isbn' => $isbn,
                'publish_year' => $book->publish_year,
                'edition_number' => $book->edition_number,
                'binding_type' => $book->binding_type,
                'paper_type' => $book->paper_type,
                'publisher_id' => $book->publisher_id,
                'publisher_ids' => $book->publisherIdList(),
                'stock_quantity' => $book->stock_quantity,
                'discount_percent' => $book->discount_percent,
                'condition' => $book->condition ?? 'new',
                'is_visible' => $book->is_visible ?? true,
                'is_sold' => false,
            ];

            foreach ($warehouseIds as $warehouseId) {
                if ($warehouseId === (string) $book->warehouse_id) {
                    continue;
                }
                if ($isbn !== '' && \App\Models\Book::where('isbn', $isbn)->where('warehouse_id', $warehouseId)->exists()) {
                    continue;
                }
                $payload = $basePayload;
                $payload['warehouse_id'] = $warehouseId;
                $created = $this->bookService->create($payload);
                $createdExtras[] = $this->bookService->getById((string) $created->getKey());
            }
        }

        return $this->successResponse([
            'book' => $book,
            'created_in_warehouses' => $createdExtras,
            'created_count' => count($createdExtras),
        ], 'Book updated');
    }

    public function destroy(string $id): JsonResponse
    {
        $employee = auth('employee')->user();
        $existing = $this->bookService->getById($id);
        if (! $existing) {
            return $this->errorResponse('Book not found', 404);
        }
        if ($employee && UserRole::isPublisherScoped($employee->role)) {
            if (! $existing->hasPublisher($employee->getManagedPublisherId())) {
                return $this->errorResponse('Forbidden. You can only delete your publisher\'s books.', 403);
            }
        }
        if ($denied = $this->denyUnmanagedBookWarehouse($employee, $existing)) {
            return $denied;
        }

        if (! $this->bookService->delete($id)) {
            return $this->errorResponse('Book not found', 404);
        }

        return $this->successResponse(null, 'Book deleted');
    }

    public function bulkDestroy(BulkDeleteBooksRequest $request): JsonResponse
    {
        $ids = array_values(array_unique(array_filter(array_map('strval', $request->validated('ids')))));
        $employee = auth('employee')->user();
        $toDelete = [];
        $forbidden = 0;
        $missing = 0;

        foreach ($ids as $id) {
            $existing = $this->bookService->getById($id, []);
            if (! $existing) {
                $missing++;
                continue;
            }
            if ($employee && UserRole::isPublisherScoped($employee->role)
                && ! $existing->hasPublisher($employee->getManagedPublisherId())) {
                $forbidden++;
                continue;
            }
            if ($this->denyUnmanagedBookWarehouse($employee, $existing) !== null) {
                $forbidden++;
                continue;
            }
            $toDelete[] = $id;
        }

        $deleted = $this->bookService->deleteMany($toDelete);

        return $this->successResponse([
            'deleted' => $deleted,
            'forbidden' => $forbidden,
            'missing' => $missing,
        ], 'Books deleted');
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalizePublisherPayload(array $data): array
    {
        $ids = [];
        if (! empty($data['publisher_ids']) && is_array($data['publisher_ids'])) {
            $ids = array_values(array_unique(array_filter(array_map('strval', $data['publisher_ids']))));
        } elseif (! empty($data['publisher_id'])) {
            $ids = [(string) $data['publisher_id']];
        }
        $data['publisher_ids'] = $ids;
        $data['publisher_id'] = $ids[0] ?? null;

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function validateBookPrices(array &$data, ?string $fallbackPublisherId = null): ?JsonResponse
    {
        if (! array_key_exists('prices', $data)) {
            return null;
        }
        if (! is_array($data['prices']) || $data['prices'] === []) {
            return $this->errorResponse('At least one currency price is required.', 422);
        }

        foreach ($data['prices'] as $code => $price) {
            if (! is_string($code) || ! preg_match('/^[A-Z]{3}$/', $code) || ! is_numeric($price) || (float) $price < 0) {
                return $this->errorResponse('Book prices must use valid three-letter currency codes and non-negative amounts.', 422);
            }
        }

        $publisherId = (string) ($data['publisher_id'] ?? ($data['publisher_ids'][0] ?? $fallbackPublisherId ?? ''));
        $publisher = $publisherId !== '' ? Publisher::query()->find($publisherId) : null;
        $settings = is_array($publisher?->settings) ? $publisher->settings : [];
        $enabledCodes = array_column(
            array_filter($settings['currencies'] ?? [], 'is_array'),
            'code'
        );
        if ($enabledCodes === []) {
            $enabledCodes = ['USD'];
        }
        if ($enabledCodes === []) {
            return $this->errorResponse('Configure currencies for this publisher before adding currency-specific book prices.', 422);
        }

        if (array_diff(array_keys($data['prices']), $enabledCodes) !== []) {
            return $this->errorResponse('Book prices may only use currencies enabled by its publisher.', 422);
        }

        $defaultCode = (string) ($settings['default_currency_code'] ?? 'USD');
        if (! array_key_exists($defaultCode, $data['prices'])) {
            return $this->errorResponse('A price is required in the publisher default currency.', 422);
        }
        $data['price'] = (float) $data['prices'][$defaultCode];

        return null;
    }

    /**
     * @param  list<string>  $warehouseIds
     */
    private function denyUnmanagedWarehouses(?object $employee, array $warehouseIds): ?JsonResponse
    {
        if (! $employee) {
            return null;
        }

        if (UserRole::isPublisherScoped($employee->role)) {
            if (! $employee->getManagedPublisherId()) {
                return $this->errorResponse('Forbidden. You are not assigned to a publisher.', 403);
            }
            foreach ($warehouseIds as $warehouseId) {
                $warehouse = $warehouseId === '' ? null : Warehouse::query()->find($warehouseId);
                if (! $warehouse || ! $employee->managesPublisher((string) ($warehouse->publisher_id ?? ''))) {
                    return $this->errorResponse('Forbidden. You can only access your publisher\'s warehouses.', 403);
                }
            }

            return null;
        }

        if (! UserRole::isLimitedToAssignedWarehouses($employee->role)) {
            return null;
        }
        $managed = $employee->getManagedWarehouseIds();
        foreach ($warehouseIds as $warehouseId) {
            if ($warehouseId === '' || ! in_array((string) $warehouseId, $managed, true)) {
                return $this->errorResponse('Forbidden. You can only access your assigned warehouses.', 403);
            }
        }

        return null;
    }

    private function denyUnmanagedBookWarehouse(?object $employee, object $book): ?JsonResponse
    {
        if (! $employee) {
            return null;
        }
        if (UserRole::isPublisherScoped($employee->role) || UserRole::isLimitedToAssignedWarehouses($employee->role)) {
            return $this->denyUnmanagedWarehouses($employee, [(string) ($book->warehouse_id ?? '')]);
        }

        return null;
    }
}
