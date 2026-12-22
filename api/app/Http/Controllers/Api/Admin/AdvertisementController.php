<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\BaseApiController;
use App\Support\AdvertisementLink;
use App\Support\PublicStorage;
use App\Models\Advertisement;
use App\Models\Book;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpKernel\Exception\HttpException;

class AdvertisementController extends BaseApiController
{
    public function publicIndex(): JsonResponse
    {
        $ads = Advertisement::query()
            ->with('book')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('_id')
            ->get();

        return $this->successResponse($ads->map(fn (Advertisement $ad) => $this->present($ad))->values());
    }

    public function index(): JsonResponse
    {
        $ads = Advertisement::query()
            ->with('book')
            ->orderBy('sort_order')
            ->orderBy('_id')
            ->get();

        return $this->successResponse($ads->map(fn (Advertisement $ad) => $this->present($ad))->values());
    }

    public function reorder(Request $request): JsonResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['required'],
        ]);

        foreach (array_values($data['ids']) as $index => $id) {
            Advertisement::query()->whereKey($id)->update(['sort_order' => $index]);
        }

        return $this->successResponse(null, 'Order updated');
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request);
        $ad = Advertisement::query()->create($data);
        $ad->load('book');

        return $this->successResponse($this->present($ad), 'Created', 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $ad = Advertisement::query()->find($id);
        if (! $ad) {
            return $this->errorResponse('Advertisement not found', 404);
        }

        $ad->fill($this->validated($request, $ad));
        $ad->save();
        $ad->load('book');

        return $this->successResponse($this->present($ad));
    }

    public function destroy(string $id): JsonResponse
    {
        $ad = Advertisement::query()->find($id);
        if (! $ad) {
            return $this->errorResponse('Advertisement not found', 404);
        }
        $ad->delete();

        return $this->successResponse(null, 'Deleted');
    }

    public function uploadImage(Request $request): JsonResponse
    {
        $request->validate([
            'image' => ['required', 'image', 'mimes:jpeg,jpg,png,gif,webp', 'max:5120'],
        ]);

        $file = $request->file('image');
        $ext = match (true) {
            str_contains((string) $file->getMimeType(), 'png') => 'png',
            str_contains((string) $file->getMimeType(), 'gif') => 'gif',
            str_contains((string) $file->getMimeType(), 'webp') => 'webp',
            default => 'jpg',
        };
        $path = $file->storeAs('advertisements', Str::uuid().'_'.time().'.'.$ext, 'public');
        if (! is_string($path) || $path === '') {
            throw new HttpException(422, 'Could not store the uploaded image.');
        }

        return $this->successResponse([
            'image' => PublicStorage::urlForDiskPath($path),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Advertisement $existing = null): array
    {
        $data = $request->validate([
            'kind' => ['required', Rule::in(['book', 'news', 'service'])],
            'eyebrow' => ['nullable', 'string', 'max:80'],
            'eyebrow_en' => ['nullable', 'string', 'max:80'],
            'title' => ['required', 'string', 'max:180'],
            'title_en' => ['nullable', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:1000'],
            'description_en' => ['nullable', 'string', 'max:1000'],
            'bullets' => ['nullable', 'array', 'max:8'],
            'bullets.*' => ['nullable', 'string', 'max:180'],
            'bullets_en' => ['nullable', 'array', 'max:8'],
            'bullets_en.*' => ['nullable', 'string', 'max:180'],
            'cta_label' => ['nullable', 'string', 'max:80'],
            'cta_label_en' => ['nullable', 'string', 'max:80'],
            'link_url' => ['nullable', 'string', 'max:500', function (string $attribute, mixed $value, \Closure $fail): void {
                if (! AdvertisementLink::isAllowed(is_string($value) ? $value : null)) {
                    $fail('The link must be an http(s) URL or a site path that starts with /.');
                }
            }],
            'book_id' => ['nullable', 'string'],
            'image' => ['nullable', 'string', 'max:500'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:9999'],
        ]);

        $data['bullets'] = $this->cleanLines($data['bullets'] ?? []);
        $data['bullets_en'] = $this->cleanLines($data['bullets_en'] ?? []);
        $data['is_active'] = array_key_exists('is_active', $data)
            ? (bool) $data['is_active']
            : ($existing?->is_active ?? true);
        $data['sort_order'] = (int) ($data['sort_order'] ?? $existing?->sort_order ?? 0);

        $bookId = trim((string) ($data['book_id'] ?? ''));
        $data['book_id'] = $bookId !== '' ? $bookId : null;

        if ($data['kind'] === 'book' && $data['book_id'] === null) {
            abort(response()->json([
                'success' => false,
                'message' => 'Choose a book for a book advertisement.',
                'data' => (object) [],
            ], 422));
        }

        if ($data['book_id'] !== null && ! Book::query()->find($data['book_id'])) {
            abort(response()->json([
                'success' => false,
                'message' => 'Book not found.',
                'data' => (object) [],
            ], 422));
        }

        if ($data['kind'] !== 'book') {
            $data['book_id'] = $data['book_id'] ?? null;
        }

        return $data;
    }

    /**
     * @param  array<int, mixed>  $lines
     * @return list<string>
     */
    private function cleanLines(array $lines): array
    {
        $clean = [];
        foreach ($lines as $line) {
            $text = trim((string) $line);
            if ($text !== '') {
                $clean[] = $text;
            }
        }

        return $clean;
    }

    /**
     * @return array<string, mixed>
     */
    private function present(Advertisement $ad): array
    {
        $book = $ad->relationLoaded('book') ? $ad->book : null;
        if ($book === null && $ad->book_id) {
            $book = Book::query()->find($ad->book_id);
        }

        return [
            '_id' => (string) $ad->getKey(),
            'kind' => $ad->kind,
            'eyebrow' => $ad->eyebrow,
            'eyebrow_en' => $ad->eyebrow_en,
            'title' => $ad->title,
            'title_en' => $ad->title_en,
            'description' => $ad->description,
            'description_en' => $ad->description_en,
            'bullets' => $ad->bullets ?? [],
            'bullets_en' => $ad->bullets_en ?? [],
            'cta_label' => $ad->cta_label,
            'cta_label_en' => $ad->cta_label_en,
            'link_url' => $ad->link_url,
            'book_id' => $ad->book_id ? (string) $ad->book_id : null,
            'image' => $ad->image,
            'is_active' => (bool) $ad->is_active,
            'sort_order' => (int) $ad->sort_order,
            'book' => $book ? [
                '_id' => (string) $book->getKey(),
                'title' => $book->title,
                'cover_image' => $book->cover_image,
                'cover_image_thumb' => $book->cover_image_thumb,
            ] : null,
        ];
    }
}
