<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\BaseFormRequest;
use App\Models\Category;
use Illuminate\Validation\Rule;

class CategoryUpdateRequest extends BaseFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $categoryId = $this->route('id');

        return [
            'parent_id' => [
                'nullable',
                'string',
                Rule::notIn([(string) $categoryId]),
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if ($value === null || $value === '') {
                        return;
                    }
                    if (! Category::query()->whereKey($value)->exists()) {
                        $fail('The selected parent category is invalid.');
                    }
                },
            ],
            'dewey_code' => ['sometimes', 'string', 'max:50', Rule::unique('categories', 'dewey_code')->ignore($categoryId, '_id')],
            'subject_title_en' => ['sometimes', 'string', 'max:255'],
            'subject_title_ar' => ['nullable', 'string', 'max:255'],
            'subject_number' => ['nullable', 'string', 'max:50'],
        ];
    }
}
