<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\BaseApiController;
use App\Support\PublicStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;

class UploadAuthorPhotoController extends BaseApiController
{
    public function __invoke(Request $request): JsonResponse
    {
        $request->validate([
            'photo' => ['required', 'image', 'mimes:jpeg,jpg,png,gif,webp', 'max:5120'],
        ]);

        $file = $request->file('photo');
        $baseName = Str::uuid().'_'.time();
        $mime = (string) $file->getMimeType();
        $ext = match (true) {
            str_contains($mime, 'png') => 'png',
            str_contains($mime, 'gif') => 'gif',
            str_contains($mime, 'webp') => 'webp',
            default => 'jpg',
        };
        $path = $file->storeAs(
            'authors',
            $baseName.'.'.$ext,
            'public'
        );
        if (! is_string($path) || $path === '') {
            throw new HttpException(422, 'Could not store the uploaded image.');
        }

        $url = PublicStorage::urlForDiskPath($path);

        return $this->successResponse(['photo' => $url]);
    }
}
