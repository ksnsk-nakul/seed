<?php

namespace App\Http\Controllers\Settings;

use App\Actions\Settings\UpdateApplicationSettings;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ApplicationUpdateRequest;
use App\Support\Installer\CronEntry;
use App\Support\Settings\Branding;
use App\Support\Settings\SettingsRepository;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ApplicationController extends Controller
{
    public function edit(SettingsRepository $settings, Branding $branding): Response
    {
        $connection = (string) config('database.default');
        $connectionConfig = config('database.connections.'.$connection, []);

        return Inertia::render('settings/application', [
            'settings' => [
                'name' => (string) $settings->get('app.name', config('app.name')),
                'url' => (string) $settings->get('app.url', config('app.url')),
                'timezone' => (string) $settings->get('app.timezone', config('app.timezone')),
                'environment' => (string) app()->environment(),
                'mail_from_address' => (string) $settings->get('mail.from_address', config('mail.from.address')),
                'mail_from_name' => (string) $settings->get('mail.from_name', config('mail.from.name')),
            ],
            'branding' => [
                'logo' => $branding->url($settings->get('app.logo_path')),
                'favicon' => $branding->url($settings->get('app.favicon_path')),
            ],
            'database' => [
                'connection' => $connection,
                'host' => $connectionConfig['host'] ?? null,
                'port' => $connectionConfig['port'] ?? null,
                'database' => $connectionConfig['database'] ?? null,
                'locked' => true,
            ],
            'cron' => CronEntry::forApplication(),
            'warnings' => [
                __('Database connection settings are locked after installation. Changing them can corrupt or lose existing data.'),
                __('Changing the application URL can break links, sessions, and password reset emails that were already sent.'),
                __('Changing the environment affects debug output, error reporting, and password rules for every request.'),
            ],
        ]);
    }

    public function update(ApplicationUpdateRequest $request, UpdateApplicationSettings $updateApplicationSettings): RedirectResponse
    {
        $updateApplicationSettings->update(
            $request->validated(),
            $request->file('logo'),
            $request->file('favicon'),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Application settings updated.')]);

        return back();
    }
}
