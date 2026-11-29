<?php

namespace App\Http\Middleware;

use App\Support\Installer\InstallationState;
use App\Support\Settings\Branding;
use App\Support\Settings\SettingsRepository;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $settings = app(SettingsRepository::class);
        $branding = app(Branding::class);

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'app' => [
                'name' => config('app.name'),
                'logo' => $branding->url($settings->get('app.logo_path')),
                'favicon' => $branding->url($settings->get('app.favicon_path')),
                'installed' => InstallationState::isInstalled(),
            ],
            'auth' => [
                'user' => $request->user(),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
