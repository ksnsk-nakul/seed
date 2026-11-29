<?php

namespace App\Providers;

use App\Support\Installer\InstallationState;
use App\Support\Settings\Branding;
use App\Support\Settings\SettingsRepository;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(SettingsRepository::class);

        if (! InstallationState::isInstalled()) {
            // The installer runs before the database is guaranteed to exist.
            // File-backed sessions, cache, and a synchronous queue keep the
            // wizard working even when the configured drivers need migrations.
            config([
                'session.driver' => 'file',
                'cache.default' => 'file',
                'queue.default' => 'sync',
            ]);
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureInstalledSettings();
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }

    /**
     * Apply persisted settings on top of the environment defaults.
     */
    protected function configureInstalledSettings(): void
    {
        if (! InstallationState::isInstalled()) {
            return;
        }

        try {
            $settings = $this->app->make(SettingsRepository::class);
            $branding = $this->app->make(Branding::class);

            config([
                'app.name' => $settings->get('app.name', config('app.name')),
                'app.url' => $settings->get('app.url', config('app.url')),
                'app.timezone' => $settings->get('app.timezone', config('app.timezone')),
                'app.favicon' => $branding->url($settings->get('app.favicon_path')),
                'mail.from.address' => $settings->get('mail.from_address', config('mail.from.address')),
                'mail.from.name' => $settings->get('mail.from_name', config('mail.from.name')),
            ]);

            date_default_timezone_set((string) config('app.timezone'));
        } catch (Throwable) {
            // Settings are optional while the database is being prepared.
        }
    }
}
