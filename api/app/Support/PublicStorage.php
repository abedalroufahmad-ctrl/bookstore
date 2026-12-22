<?php

namespace App\Support;

class PublicStorage
{
    /**
     * Full public URL for a file on the public disk (e.g. covers/foo.jpg).
     * Files exist once under storage/app/public; the site serves them via /storage.
     */
    public static function urlForDiskPath(string $diskRelativePath): string
    {
        $diskRelativePath = ltrim(str_replace('\\', '/', $diskRelativePath), '/');

        return self::absoluteStorageUrl('/storage/'.$diskRelativePath);
    }

    /** Persist uploads and form values in the database as a full HTTPS/HTTP URL. */
    public static function persistMediaUrl(mixed $value): ?string
    {
        return self::toAbsoluteMediaUrl($value);
    }

    /** API responses always expose a full URL (upgrade legacy /storage paths). */
    public static function presentMediaUrl(mixed $value): ?string
    {
        return self::toAbsoluteMediaUrl($value);
    }

    private static function toAbsoluteMediaUrl(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        if (preg_match('#^https?://#i', $value)) {
            $path = parse_url($value, PHP_URL_PATH);
            $canonical = self::canonicalStoragePath(is_string($path) ? $path : null);
            if ($canonical !== null) {
                return self::absoluteStorageUrl($canonical);
            }

            return $value;
        }

        $canonical = self::canonicalStoragePath($value);
        if ($canonical !== null) {
            return self::absoluteStorageUrl($canonical);
        }

        if (str_starts_with($value, 'storage/')) {
            return self::absoluteStorageUrl('/'.$value);
        }

        return $value;
    }

    private static function absoluteStorageUrl(string $storagePath): string
    {
        $base = rtrim((string) config('app.url'), '/');
        $path = '/'.ltrim($storagePath, '/');

        return $base.$path;
    }

    /**
     * Map filesystem / mistaken paths to /storage/{covers|authors|...}/file.
     */
    private static function canonicalStoragePath(?string $path): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }

        $path = '/'.ltrim($path, '/');

        if (str_starts_with($path, '/storage/') && ! str_starts_with($path, '/storage/app/public/')) {
            return $path;
        }

        if (preg_match('#/storage/app/public/(.+)$#', $path, $matches)) {
            return '/storage/'.$matches[1];
        }

        if (preg_match('#/laravel/storage/app/public/(.+)$#', $path, $matches)) {
            return '/storage/'.$matches[1];
        }

        return null;
    }
}