<?php

namespace App\Http\Requests\Admin;

class AuthorPhoto
{
    /**
     * Accept a site path or an absolute URL. A pipe inside a regex string
     * is split by Laravel's rule parser, so this is a closure instead.
     *
     * @return array<int, mixed>
     */
    public static function rules(): array
    {
        return [
            'nullable',
            'string',
            'max:500',
            static function (string $attribute, mixed $value, \Closure $fail): void {
                if (! is_string($value) || $value === '') {
                    return;
                }
                if (preg_match('#\Ahttps?://\S+\z#', $value) === 1) {
                    return;
                }
                if (
                    preg_match('#\A/storage/[A-Za-z0-9._/-]+\z#', $value) === 1
                    && ! str_contains($value, '..')
                ) {
                    return;
                }
                $fail('The photo field must be a valid URL.');
            },
        ];
    }
}
