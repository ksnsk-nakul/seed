<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Support\Installer\CronEntry;
use App\Support\Settings\SettingsRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Artisan;
use Inertia\Inertia;
use Inertia\Response;

class SystemController extends Controller
{
    /**
     * @var array<string, string>
     */
    private const COMMANDS = [
        'cache' => 'cache:clear',
        'config' => 'config:clear',
        'route' => 'route:clear',
        'view' => 'view:clear',
        'optimize' => 'optimize',
        'optimize-clear' => 'optimize:clear',
    ];

    public function edit(SettingsRepository $settings): Response
    {
        return Inertia::render('settings/system', [
            'drivers' => [
                'database' => (string) config('database.default'),
                'cache' => (string) config('cache.default'),
                'queue' => (string) config('queue.default'),
                'session' => (string) config('session.driver'),
                'mail' => (string) config('mail.default'),
                'filesystem' => (string) config('filesystems.default'),
                'redis' => (string) config('database.redis.client'),
            ],
            'installed' => [
                'at' => $settings->get('install.installed_at'),
                'php' => $settings->get('install.php', PHP_VERSION),
                'laravel' => $settings->get('install.laravel', app()->version()),
                'database' => $settings->get('install.database_connection', config('database.default')),
            ],
            'cron' => CronEntry::forApplication(),
        ]);
    }

    public function clear(string $action): RedirectResponse
    {
        abort_unless(array_key_exists($action, self::COMMANDS), 404);

        Artisan::call(self::COMMANDS[$action]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __(':command completed.', ['command' => self::COMMANDS[$action]]),
        ]);

        return back();
    }
}
