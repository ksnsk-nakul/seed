<?php

namespace App\Support\Installer;

use Illuminate\Support\Facades\File;

final class DatabaseConfig
{
    /**
     * Build a Laravel connection configuration from installer input.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public static function make(array $input): array
    {
        $connection = (string) ($input['connection'] ?? 'sqlite');

        if ($connection === 'sqlite') {
            $path = self::sqlitePath((string) ($input['database'] ?? ''));

            if ($path !== ':memory:') {
                File::ensureDirectoryExists(dirname($path));

                if (! File::exists($path)) {
                    File::put($path, '');
                }
            }

            return [
                'driver' => 'sqlite',
                'database' => $path,
                'prefix' => '',
                'foreign_key_constraints' => true,
            ];
        }

        $base = [
            'driver' => $connection,
            'host' => (string) ($input['host'] ?? '127.0.0.1'),
            'port' => (string) ($input['port'] ?? self::defaultPort($connection)),
            'database' => (string) ($input['database'] ?? ''),
            'username' => (string) ($input['username'] ?? ''),
            'password' => (string) ($input['password'] ?? ''),
            'prefix' => '',
        ];

        return match ($connection) {
            'mysql', 'mariadb' => [
                ...$base,
                'charset' => 'utf8mb4',
                'collation' => 'utf8mb4_unicode_ci',
                'prefix_indexes' => true,
                'strict' => true,
                'engine' => null,
            ],
            'pgsql' => [
                ...$base,
                'charset' => 'utf8',
                'prefix_indexes' => true,
                'search_path' => 'public',
                'sslmode' => 'prefer',
            ],
            'sqlsrv' => [
                ...$base,
                'charset' => 'utf8',
                'prefix_indexes' => true,
            ],
            default => $base,
        };
    }

    /**
     * Environment variables for the selected connection.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, string>
     */
    public static function environment(array $input): array
    {
        $connection = (string) ($input['connection'] ?? 'sqlite');

        if ($connection === 'sqlite') {
            return [
                'DB_CONNECTION' => 'sqlite',
                'DB_DATABASE' => self::sqlitePath((string) ($input['database'] ?? '')),
            ];
        }

        return [
            'DB_CONNECTION' => $connection,
            'DB_HOST' => (string) ($input['host'] ?? '127.0.0.1'),
            'DB_PORT' => (string) ($input['port'] ?? self::defaultPort($connection)),
            'DB_DATABASE' => (string) ($input['database'] ?? ''),
            'DB_USERNAME' => (string) ($input['username'] ?? ''),
            'DB_PASSWORD' => (string) ($input['password'] ?? ''),
        ];
    }

    public static function sqlitePath(string $path): string
    {
        $path = trim($path);

        if ($path === '' || $path === ':memory:') {
            return $path === ':memory:' ? ':memory:' : database_path('database.sqlite');
        }

        if (str_starts_with($path, '/') || preg_match('/^[A-Za-z]:[\\\\\\/]/', $path) === 1) {
            return $path;
        }

        return base_path($path);
    }

    public static function defaultPort(string $connection): string
    {
        return match ($connection) {
            'pgsql' => '5432',
            'sqlsrv' => '1433',
            default => '3306',
        };
    }
}
