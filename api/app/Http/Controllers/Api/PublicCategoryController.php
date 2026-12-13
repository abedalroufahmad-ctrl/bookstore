<?php

namespace App\Http\Controllers\Api;

use App\Infrastructure\Services\CachedCatalogService;
use App\Infrastructure\Services\CategoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicCategoryController extends BaseApiController
{
    public function __construct(
        protected CachedCatalogService $catalogService,
        protected CategoryService $categoryService
    ) {}

    /**
     * Public category list for browsing (Dewey classification).
     * Cached when CACHE_CATALOG_ENABLED=true.
     */
    public function index(Request $request): JsonResponse
    {
        $filters = [];
        if ($request->filled('search')) {
            $filters['search'] = $request->get('search');
        }
        if ($request->boolean('roots_only')) {
            $filters['roots_only'] = true;
        }
        if ($request->filled('parent_id')) {
            $filters['parent_id'] = $request->get('parent_id');
        }
        $perPage = min((int) $request->get('per_page', 33), 200);

        $categories = $this->catalogService->getCachedCategories($filters, $perPage);

        return $this->successResponse($categories);
    }

    public function show(string $id): JsonResponse
    {
        $category = $this->categoryService->getById($id, ['parent']);

        if (! $category) {
            return $this->errorResponse('Category not found', 404);
        }

        return $this->successResponse($category);
    }
}
