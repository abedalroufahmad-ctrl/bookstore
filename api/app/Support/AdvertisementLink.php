<?php

namespace App\Support;

final class AdvertisementLink
{
    public static function isAllowed(?string $value): bool
    {
        if ($value === null) {
            return true;
        }

        $value = trim($value);
        if ($value === '') {
            return true;
        }

        if (str_starts_with($value, '/') && ! str_starts_with($value, '//') && ! str_contains($value, '\\')) {
            return ! preg_match('/[\x00-\x1F\x7F]/', $value);
        }

        $parts = parse_url($value);
        if (! is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            return false;
        }
        if (isset($parts['user']) || isset($parts['pass'])) {
            return false;
        }

        $scheme = strtolower((string) $parts['scheme']);

        return in_array($scheme, ['http', 'https'], true);
    }
}
