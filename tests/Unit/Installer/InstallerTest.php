<?php

use App\Support\Installer\InstallationState;
use App\Support\Installer\Installer;
use App\Support\Settings\SettingsRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

uses(TestCase::class);

test('the installer writes the environment, migrates, and creates an administrator', function () {
    $suffix = uniqid();
    $envPath = storage_path('framework/testing/installer-'.$suffix.'.env');
    $lockPath = storage_path('framework/testing/installer-'.$suffix.'.lock');
    $databasePath = storage_path('framework/testing/installer-'.$suffix.'.sqlite');

    File::ensureDirectoryExists(dirname($envPath));
    @unlink($envPath);
    @unlink($lockPath);
    @unlink($databasePath);

    config([
        'app.environment_file' => $envPath,
        'app.installation_lock_path' => $lockPath,
        'app.installed' => false,
        'app.key' => null,
    ]);

    try {
        $user = app(Installer::class)->install([
            'database' => [
                'connection' => 'sqlite',
                'database' => $databasePath,
            ],
            'admin' => [
                'name' => 'Ada Lovelace',
                'email' => 'ada@example.com',
                'password' => Hash::make('Password123'),
            ],
            'application' => [
                'name' => 'Seed Test',
                'url' => 'https://seed.test',
                'timezone' => 'UTC',
                'environment' => 'production',
            ],
            'services' => [
                'cache_store' => 'file',
                'queue_connection' => 'sync',
                'session_driver' => 'file',
                'mail_mailer' => 'log',
                'mail_from_address' => 'hello@seed.test',
                'mail_from_name' => 'Seed Test',
                'redis_host' => '127.0.0.1',
                'redis_port' => '6379',
                'redis_password' => '',
            ],
        ]);

        expect($user->is_admin)->toBeTrue()
            ->and($user->email)->toBe('ada@example.com')
            ->and(Hash::check('Password123', $user->password))->toBeTrue()
            ->and($user->email_verified_at)->not->toBeNull();

        $environment = File::get($envPath);

        expect($environment)
            ->toContain('APP_NAME="Seed Test"')
            ->toContain('APP_INSTALLED=true')
            ->toContain('DB_CONNECTION=sqlite')
            ->toContain('CACHE_STORE=file')
            ->toContain('APP_KEY=base64:');

        expect(File::exists($lockPath))->toBeTrue();
        expect(InstallationState::isInstalled())->toBeTrue();

        $settings = app(SettingsRepository::class);

        expect($settings->get('app.name'))->toBe('Seed Test')
            ->and($settings->get('install.database_connection'))->toBe('sqlite')
            ->and($settings->get('install.admin_email'))->toBe('ada@example.com');
    } finally {
        DB::purge();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
        ]);

        @unlink($envPath);
        @unlink($lockPath);
        @unlink($databasePath);
    }
});
