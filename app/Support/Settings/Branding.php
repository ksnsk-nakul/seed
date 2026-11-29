<?php

namespace App\Support\Settings;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Stores and resolves the optional logo and favicon files.
 */
final class Branding
{
    private const DISK = 'public';

    public function store(UploadedFile $file, string $kind): string
    {
        return (string) $file->store('branding', self::DISK);
    }

    public function delete(?string $path): void
    {
        if ($path !== null && $path !== '') {
            Storage::disk(self::DISK)->delete($path);
        }
    }

    public function url(?string $path): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }

        return Storage::disk(self::DISK)->url($path);
    }
}
