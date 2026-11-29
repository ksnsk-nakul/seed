<?php

namespace App\Support\Installer;

use Illuminate\Support\Facades\File;

final class InstallationState
{
    public static function lockPath(): string
    {
        $configured = config('app.installation_lock_path');

        return is_string($configured) && $configured !== ''
            ? $configured
            : storage_path('app/installed.lock');
    }

    public static function environmentPath(): string
    {
        $configured = config('app.environment_file');

        return is_string($configured) && $configured !== ''
            ? $configured
            : base_path('.env');
    }

    public static function isInstalled(): bool
    {
        return (bool) config('app.installed', false) || is_file(self::lockPath());
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    public static function markInstalled(array $metadata = []): void
    {
        File::ensureDirectoryExists(dirname(self::lockPath()));

        File::put(self::lockPath(), json_encode([
            'installed_at' => now()->toIso8601String(),
            'php' => PHP_VERSION,
            'laravel' => app()->version(),
            ...$metadata,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES).PHP_EOL);
    }

    public static function forget(): void
    {
        File::delete(self::lockPath());
    }
}
