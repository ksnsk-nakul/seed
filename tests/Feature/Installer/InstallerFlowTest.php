<?php

use App\Support\Installer\InstallationState;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->lockPath = storage_path('framework/testing/installer-'.uniqid().'.lock');
    $this->databasePath = storage_path('framework/testing/installer-'.uniqid().'.sqlite');

    config([
        'app.installed' => false,
        'app.installation_lock_path' => $this->lockPath,
    ]);
});

afterEach(function () {
    @unlink($this->lockPath);
    @unlink($this->databasePath);
});

test('uninstalled applications are redirected to the installer', function () {
    $this->get('/')->assertRedirect(route('install.show'));
});

test('the installer page renders the requirement report', function () {
    $this->get(route('install.show'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('install/index')
            ->where('step', 1)
            ->has('requirements.checks')
            ->has('requirements.summary')
            ->has('defaults.database.connection')
            ->has('cron'));
});

test('a failed database connection keeps the installer on the database step', function () {
    $this->withSession([
        'installer' => [
            'requirements' => ['accepted_at' => now()->toIso8601String(), 'warnings' => 0],
        ],
    ]);

    $response = $this->post(route('install.database'), [
        'connection' => 'mysql',
        'host' => '127.0.0.1',
        'port' => '1',
        'database' => 'missing',
        'username' => 'nobody',
        'password' => 'secret',
    ]);

    $response->assertSessionHasErrors('database');
    $response->assertSessionMissing('installer.database');
});

test('a working sqlite connection advances the installer to the administrator step', function () {
    $this->withSession([
        'installer' => [
            'requirements' => ['accepted_at' => now()->toIso8601String(), 'warnings' => 0],
        ],
    ]);

    $this->post(route('install.database'), [
        'connection' => 'sqlite',
        'database' => $this->databasePath,
    ])->assertRedirect(route('install.show'));

    $this->get(route('install.show'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('step', 3)
            ->where('installer.database.connection', 'sqlite')
            ->where('installer.database_result.ok', true));
});

test('the application step stores branding and starting over removes it', function () {
    Storage::fake('public');

    $this->withSession([
        'installer' => [
            'requirements' => ['accepted_at' => now()->toIso8601String(), 'warnings' => 0],
            'database' => ['connection' => 'sqlite'],
            'admin' => ['name' => 'Ada', 'email' => 'ada@example.com', 'password' => 'secret'],
        ],
    ]);

    $this->post(route('install.application'), [
        'name' => 'Seed',
        'url' => 'https://seed.test',
        'timezone' => 'UTC',
        'environment' => 'production',
        'logo' => UploadedFile::fake()->create('logo.png', 20, 'image/png'),
        'favicon' => UploadedFile::fake()->create('favicon.png', 10, 'image/png'),
    ])->assertRedirect(route('install.show'));

    expect(Storage::disk('public')->allFiles('branding'))->toHaveCount(2);

    $this->get(route('install.show'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('step', 5)
            ->where('installer.application.name', 'Seed')
            ->where('installer.application.logo_url', fn (mixed $url): bool => is_string($url) && str_contains($url, '/storage/branding/')));

    $this->post(route('install.reset'))
        ->assertRedirect(route('install.show'));

    expect(Storage::disk('public')->allFiles('branding'))->toBeEmpty();
});

test('installation cannot finish before every step is complete', function () {
    $this->post(route('install.finish'))
        ->assertRedirect(route('install.show'))
        ->assertSessionHasErrors('install');
});

test('the installer is unavailable once the application is installed', function () {
    config(['app.installed' => true]);

    $this->get(route('install.show'))->assertRedirect(route('home'));
});

test('starting over clears the installer session', function () {
    $this->withSession([
        'installer' => [
            'requirements' => ['accepted_at' => now()->toIso8601String(), 'warnings' => 0],
            'database' => ['connection' => 'sqlite'],
        ],
    ]);

    $this->post(route('install.reset'))
        ->assertRedirect(route('install.show'))
        ->assertSessionMissing('installer');

    expect(InstallationState::isInstalled())->toBeFalse();
});
