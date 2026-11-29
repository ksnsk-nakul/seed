<?php

namespace App\Support\Installer;

use App\Models\User;
use App\Support\Settings\SettingsRepository;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Throwable;

final class Installer
{
    public function __construct(private readonly SettingsRepository $settings) {}

    /**
     * Run the installation: write the environment, migrate, create the
     * administrator, persist settings, and lock the application.
     *
     * @param  array{
     *     database: array<string, mixed>,
     *     admin: array{name: string, email: string, password: string},
     *     application: array<string, mixed>,
     *     services: array<string, mixed>
     * }  $data
     */
    public function install(array $data): User
    {
        $database = $data['database'];
        $admin = $data['admin'];
        $application = $data['application'];
        $services = $data['services'];

        $writer = new EnvironmentWriter(InstallationState::environmentPath());

        $writer->set($this->environmentValues($database, $application, $services));

        $this->applyDatabaseConfig($database);
        $this->applyRuntimeConfig($application, $services);

        Artisan::call('migrate', ['--force' => true]);

        $user = $this->createAdministrator($admin);

        $this->storeSettings($application, $services, $database, $admin);

        if (! app()->runningUnitTests()) {
            try {
                Artisan::call('storage:link');
            } catch (Throwable) {
                // A link may already exist, or the filesystem may disallow it.
            }
        }

        $writer->set(['APP_INSTALLED' => 'true']);

        InstallationState::markInstalled([
            'app_name' => $application['name'],
            'database' => $database['connection'],
            'database_name' => $database['database'] ?? null,
            'admin' => $admin['email'],
        ]);

        Artisan::call('config:clear');

        return $user;
    }

    /**
     * @param  array<string, mixed>  $database
     * @param  array<string, mixed>  $application
     * @param  array<string, mixed>  $services
     * @return array<string, string>
     */
    private function environmentValues(array $database, array $application, array $services): array
    {
        $key = (string) config('app.key');

        if ($key === '') {
            $key = 'base64:'.base64_encode(random_bytes(32));
        }

        $values = [
            'APP_NAME' => (string) $application['name'],
            'APP_ENV' => (string) ($application['environment'] ?? 'production'),
            'APP_DEBUG' => ($application['environment'] ?? 'production') === 'local' ? 'true' : 'false',
            'APP_KEY' => $key,
            'APP_URL' => (string) $application['url'],
            'APP_TIMEZONE' => (string) ($application['timezone'] ?? 'UTC'),
            'APP_INSTALLED' => 'false',
            'SESSION_DRIVER' => (string) $services['session_driver'],
            'CACHE_STORE' => (string) $services['cache_store'],
            'QUEUE_CONNECTION' => (string) $services['queue_connection'],
            'MAIL_MAILER' => (string) $services['mail_mailer'],
            'MAIL_FROM_ADDRESS' => (string) $services['mail_from_address'],
            'MAIL_FROM_NAME' => (string) ($services['mail_from_name'] ?? $application['name']),
            'REDIS_CLIENT' => 'phpredis',
            'REDIS_HOST' => (string) ($services['redis_host'] ?? '127.0.0.1'),
            'REDIS_PORT' => (string) ($services['redis_port'] ?? '6379'),
            'REDIS_PASSWORD' => filled($services['redis_password'] ?? null)
                ? (string) $services['redis_password']
                : 'null',
        ];

        if ($services['mail_mailer'] === 'smtp') {
            $values['MAIL_HOST'] = (string) ($services['mail_host'] ?? '127.0.0.1');
            $values['MAIL_PORT'] = (string) ($services['mail_port'] ?? '2525');
            $values['MAIL_USERNAME'] = (string) ($services['mail_username'] ?? '');
            $values['MAIL_PASSWORD'] = (string) ($services['mail_password'] ?? '');
            $values['MAIL_SCHEME'] = match ($services['mail_encryption'] ?? 'tls') {
                'ssl' => 'smtps',
                'none' => 'null',
                default => 'smtp',
            };
        }

        return [...$values, ...DatabaseConfig::environment($database)];
    }

    /**
     * @param  array<string, mixed>  $database
     */
    private function applyDatabaseConfig(array $database): void
    {
        $connection = (string) $database['connection'];

        config([
            'database.default' => $connection,
            'database.connections.'.$connection => DatabaseConfig::make($database),
        ]);

        DB::purge($connection);
        DB::purge();
    }

    /**
     * @param  array<string, mixed>  $application
     * @param  array<string, mixed>  $services
     */
    private function applyRuntimeConfig(array $application, array $services): void
    {
        config([
            'app.name' => (string) $application['name'],
            'app.url' => (string) $application['url'],
            'app.timezone' => (string) ($application['timezone'] ?? 'UTC'),
            'session.driver' => (string) $services['session_driver'],
            'cache.default' => (string) $services['cache_store'],
            'queue.default' => (string) $services['queue_connection'],
            'mail.default' => (string) $services['mail_mailer'],
            'mail.from.address' => (string) $services['mail_from_address'],
            'mail.from.name' => (string) ($services['mail_from_name'] ?? $application['name']),
        ]);

        date_default_timezone_set((string) config('app.timezone'));
    }

    /**
     * @param  array{name: string, email: string, password: string}  $admin
     */
    private function createAdministrator(array $admin): User
    {
        $user = User::query()->firstOrNew(['email' => $admin['email']]);

        $user->forceFill([
            'name' => $admin['name'],
            'email' => $admin['email'],
            'password' => Hash::isHashed($admin['password'])
                ? $admin['password']
                : Hash::make($admin['password']),
            'is_admin' => true,
            'email_verified_at' => $user->email_verified_at ?? now(),
        ])->save();

        return $user;
    }

    /**
     * @param  array<string, mixed>  $application
     * @param  array<string, mixed>  $services
     * @param  array<string, mixed>  $database
     * @param  array{name: string, email: string, password: string}  $admin
     */
    private function storeSettings(array $application, array $services, array $database, array $admin): void
    {
        $values = [
            'app.name' => (string) $application['name'],
            'app.url' => (string) $application['url'],
            'app.timezone' => (string) ($application['timezone'] ?? 'UTC'),
            'app.environment' => (string) ($application['environment'] ?? 'production'),
            'mail.from_address' => (string) $services['mail_from_address'],
            'mail.from_name' => (string) ($services['mail_from_name'] ?? $application['name']),
            'services.cache' => (string) $services['cache_store'],
            'services.queue' => (string) $services['queue_connection'],
            'services.session' => (string) $services['session_driver'],
            'services.mail' => (string) $services['mail_mailer'],
            'install.installed_at' => now()->toIso8601String(),
            'install.php' => PHP_VERSION,
            'install.laravel' => app()->version(),
            'install.database_connection' => (string) $database['connection'],
            'install.database_name' => (string) ($database['database'] ?? ''),
            'install.database_host' => (string) ($database['host'] ?? ''),
            'install.admin_email' => $admin['email'],
        ];

        $logo = $application['logo_path'] ?? null;
        $favicon = $application['favicon_path'] ?? null;

        if (filled($logo)) {
            $values['app.logo_path'] = (string) $logo;
        } else {
            $this->settings->forget('app.logo_path');
        }

        if (filled($favicon)) {
            $values['app.favicon_path'] = (string) $favicon;
        } else {
            $this->settings->forget('app.favicon_path');
        }

        $this->settings->setMany($values);
    }
}
