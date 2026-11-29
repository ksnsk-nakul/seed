<?php

namespace App\Http\Controllers\Installer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Installer\AdminStepRequest;
use App\Http\Requests\Installer\ApplicationStepRequest;
use App\Http\Requests\Installer\DatabaseStepRequest;
use App\Http\Requests\Installer\ServicesStepRequest;
use App\Support\Installer\CronEntry;
use App\Support\Installer\DatabaseTester;
use App\Support\Installer\Installer;
use App\Support\Installer\RequirementChecker;
use App\Support\Settings\Branding;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;
use Throwable;

class InstallerController extends Controller
{
    private const SESSION_KEY = 'installer';

    public function show(Request $request, RequirementChecker $checker, Branding $branding): Response
    {
        $data = $this->data($request);

        return Inertia::render('install/index', [
            'step' => $this->currentStep($data),
            'requirements' => $checker->check(),
            'installer' => $this->publicData($data, $branding),
            'defaults' => $this->defaults(),
            'cron' => CronEntry::forApplication(),
            'versions' => [
                'php' => PHP_VERSION,
                'laravel' => app()->version(),
            ],
        ]);
    }

    public function requirements(Request $request, RequirementChecker $checker): RedirectResponse
    {
        $result = $checker->check();

        if ($result['summary']['error'] > 0) {
            return back()->withErrors([
                'requirements' => __('Fix the failed requirements before continuing.'),
            ]);
        }

        $data = $this->data($request);
        $data['requirements'] = [
            'accepted_at' => now()->toIso8601String(),
            'warnings' => $result['summary']['warning'],
        ];

        $this->put($request, $data);

        return to_route('install.show');
    }

    public function database(DatabaseStepRequest $request, DatabaseTester $tester): RedirectResponse
    {
        $validated = $request->validated();
        $data = $this->data($request);
        $result = $tester->test($validated);

        if (! $result['ok']) {
            return back()
                ->withErrors(['database' => $result['message']])
                ->withInput();
        }

        if ($validated['connection'] === 'sqlite') {
            $validated = [
                'connection' => 'sqlite',
                'database' => $validated['database'] ?? null,
            ];
        } elseif (($validated['password'] ?? '') === '' && isset($data['database']['password'])) {
            $validated['password'] = $data['database']['password'];
        }

        $data['database'] = $validated;
        $data['database_result'] = $result;

        $this->put($request, $data);

        return to_route('install.show');
    }

    public function admin(AdminStepRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $data = $this->data($request);
        $data['admin'] = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
        ];

        $this->put($request, $data);

        return to_route('install.show');
    }

    public function application(ApplicationStepRequest $request, Branding $branding): RedirectResponse
    {
        $data = $this->data($request);
        $existing = $data['application'] ?? [];

        $application = $request->safe()->except([
            'logo', 'favicon', 'remove_logo', 'remove_favicon',
        ]);

        $logoPath = $existing['logo_path'] ?? null;
        $faviconPath = $existing['favicon_path'] ?? null;

        if ($request->boolean('remove_logo')) {
            $branding->delete($logoPath);
            $logoPath = null;
        }

        if ($request->hasFile('logo')) {
            $branding->delete($logoPath);
            $logoPath = $branding->store($request->file('logo'), 'logo');
        }

        if ($request->boolean('remove_favicon')) {
            $branding->delete($faviconPath);
            $faviconPath = null;
        }

        if ($request->hasFile('favicon')) {
            $branding->delete($faviconPath);
            $faviconPath = $branding->store($request->file('favicon'), 'favicon');
        }

        $application['logo_path'] = $logoPath;
        $application['favicon_path'] = $faviconPath;
        $data['application'] = $application;

        $this->put($request, $data);

        return to_route('install.show');
    }

    public function services(ServicesStepRequest $request): RedirectResponse
    {
        $services = $request->validated();
        unset($services['cron_acknowledged']);

        $data = $this->data($request);
        $existing = $data['services'] ?? [];

        foreach (['mail_password', 'redis_password'] as $secret) {
            if (($services[$secret] ?? '') === '' && isset($existing[$secret])) {
                $services[$secret] = $existing[$secret];
            }
        }

        $data['services'] = $services;

        $this->put($request, $data);

        return to_route('install.show');
    }

    public function finish(Request $request, Installer $installer): RedirectResponse
    {
        $data = $this->data($request);
        $missing = $this->missingStep($data);

        if ($missing !== null) {
            return to_route('install.show')->withErrors([
                'install' => __('Complete step :step before installing.', ['step' => $missing]),
            ]);
        }

        try {
            $installer->install($this->installationPayload($data));
        } catch (Throwable $exception) {
            report($exception);

            return back()->withErrors([
                'install' => __('Installation failed: :message', ['message' => $exception->getMessage()]),
            ]);
        }

        $request->session()->forget(self::SESSION_KEY);
        $request->session()->regenerate();

        return redirect()
            ->route('login')
            ->with('status', __('Installation complete. Sign in with your administrator account.'));
    }

    public function reset(Request $request, Branding $branding): RedirectResponse
    {
        $data = $this->data($request);

        $branding->delete($data['application']['logo_path'] ?? null);
        $branding->delete($data['application']['favicon_path'] ?? null);

        $request->session()->forget(self::SESSION_KEY);

        return to_route('install.show');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function currentStep(array $data): int
    {
        return $this->missingStep($data) ?? 6;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function missingStep(array $data): ?int
    {
        $steps = [
            1 => 'requirements',
            2 => 'database',
            3 => 'admin',
            4 => 'application',
            5 => 'services',
        ];

        foreach ($steps as $step => $key) {
            if (! isset($data[$key])) {
                return $step;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function publicData(array $data, Branding $branding): array
    {
        $database = $data['database'] ?? null;

        if (is_array($database)) {
            unset($database['password']);
        }

        $admin = $data['admin'] ?? null;

        if (is_array($admin)) {
            unset($admin['password']);
        }

        $application = $data['application'] ?? [];
        $application['logo_url'] = $branding->url($application['logo_path'] ?? null);
        $application['favicon_url'] = $branding->url($application['favicon_path'] ?? null);
        unset($application['logo_path'], $application['favicon_path']);

        $services = $data['services'] ?? null;

        if (is_array($services)) {
            unset($services['mail_password'], $services['redis_password']);
        }

        return [
            'database' => $database,
            'database_result' => $data['database_result'] ?? null,
            'admin' => $admin,
            'application' => $application,
            'services' => $services,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function defaults(): array
    {
        $database = config('database.default');
        $database = in_array($database, ['sqlite', 'mysql', 'mariadb', 'pgsql', 'sqlsrv'], true)
            ? $database
            : 'sqlite';

        $cache = config('cache.default');
        $cache = in_array($cache, ['database', 'file', 'redis', 'memcached', 'array'], true)
            ? $cache
            : 'database';

        $queue = config('queue.default');
        $queue = in_array($queue, ['database', 'redis', 'sync'], true) ? $queue : 'sync';

        $session = config('session.driver');
        $session = in_array($session, ['database', 'file', 'redis', 'cookie'], true)
            ? $session
            : 'database';

        $mail = config('mail.default');
        $mail = in_array($mail, ['log', 'smtp', 'array', 'ses', 'postmark', 'resend', 'mailgun'], true)
            ? $mail
            : 'log';

        return [
            'application' => [
                'name' => (string) config('app.name'),
                'url' => (string) config('app.url'),
                'timezone' => (string) config('app.timezone'),
                'environment' => app()->environment() === 'production' ? 'production' : 'local',
            ],
            'database' => [
                'connection' => $database,
                'host' => (string) config('database.connections.mysql.host', '127.0.0.1'),
                'port' => (string) config('database.connections.mysql.port', '3306'),
                'database' => (string) config('database.connections.sqlite.database', database_path('database.sqlite')),
                'username' => (string) config('database.connections.mysql.username', 'root'),
            ],
            'services' => [
                'cache_store' => $cache,
                'queue_connection' => $queue,
                'session_driver' => $session,
                'mail_mailer' => $mail,
                'mail_from_address' => (string) config('mail.from.address', 'hello@example.com'),
                'mail_from_name' => (string) config('mail.from.name', config('app.name')),
                'redis_host' => (string) config('database.redis.default.host', '127.0.0.1'),
                'redis_port' => (string) config('database.redis.default.port', '6379'),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{
     *     database: array<string, mixed>,
     *     admin: array{name: string, email: string, password: string},
     *     application: array<string, mixed>,
     *     services: array<string, mixed>
     * }
     */
    private function installationPayload(array $data): array
    {
        $database = $data['database'] ?? null;
        $admin = $data['admin'] ?? null;
        $application = $data['application'] ?? null;
        $services = $data['services'] ?? null;

        if (! is_array($database) || ! is_array($admin) || ! is_array($application) || ! is_array($services)) {
            throw new RuntimeException('The installer session is incomplete.');
        }

        return [
            'database' => $database,
            'admin' => [
                'name' => (string) ($admin['name'] ?? ''),
                'email' => (string) ($admin['email'] ?? ''),
                'password' => (string) ($admin['password'] ?? ''),
            ],
            'application' => $application,
            'services' => $services,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function data(Request $request): array
    {
        $data = $request->session()->get(self::SESSION_KEY, []);

        return is_array($data) ? $data : [];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function put(Request $request, array $data): void
    {
        $request->session()->put(self::SESSION_KEY, $data);
    }
}
