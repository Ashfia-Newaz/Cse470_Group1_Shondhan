<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * S4 – Shared image upload helper (used by F1, F6, F7).
 *
 * One-time setup:  php artisan storage:link
 * Show an image:   <img src="{{ asset('storage/'.$model->photo) }}">
 */
class ImageUploader
{
    /** Validation rule to reuse in every form that takes a photo. */
    public const RULE = 'image|mimes:jpg,jpeg,png,webp|max:4096'; // 4 MB

    /** Store the file under storage/app/public/{folder} and return the relative path. */
    public static function store(?UploadedFile $file, string $folder): ?string
    {
        if (! $file) {
            return null;
        }

        return $file->store($folder, 'public');
    }

    /** Remove an old image (e.g. when replacing or deleting a record). */
    public static function delete(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
