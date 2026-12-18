<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\BaseFormRequest;
use App\Models\Category;

class CategoryStoreRequest extends BaseFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'parent_id' => ['nullable', 'string', function (string $attribute, mixed $value, \Closure $fail): void {
                if ($value === null || $value === '') {
                    return;
                }
                if (! Category::query()->whereKey($value)->exists()) {
                    $fail('The selected parent category is invalid.');
                }
            }],
            'dewey_code' => ['required', 'string', 'max:50', 'unique:categories,dewey_code'],
            'subject_title_en' => ['required', 'string', 'max:255'],
            'subject_title_ar' => ['nullable', 'string', 'max:255'],
            'subject_number' => ['nullable', 'string', 'max:50'],
        ];
    }
}
