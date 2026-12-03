<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\BaseFormRequest;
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
                'integer',
                'exists:categories,id',
                Rule::notIn([(int) $categoryId]),
            ],
            'dewey_code' => ['sometimes', 'string', 'max:50', Rule::unique('categories', 'dewey_code')->ignore($categoryId, 'id')],
            'subject_title_en' => ['sometimes', 'string', 'max:255'],
            'subject_title_ar' => ['nullable', 'string', 'max:255'],
            'subject_number' => ['nullable', 'string', 'max:50'],
        ];
    }
}
