<?php

namespace App\Models\Concerns;

/**
 * MongoDB returns JSON fields as arrays. Laravel's array/object casts call json_decode,
 * which only accepts a string.
 */
trait AcceptsNativeJson
{
    public function fromJson($value, $asObject = false)
    {
        if (is_array($value)) {
            return $asObject ? (object) $value : $value;
        }

        if (is_object($value)) {
            $decoded = json_decode(json_encode($value), ! $asObject);

            return $decoded ?? ($asObject ? (object) [] : []);
        }

        return parent::fromJson($value, $asObject);
    }
}
