<?php

use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('public');

    $this->admin = User::factory()->create(['is_admin' => true]);
    $this->member = User::factory()->create(['is_admin' => false]);

    $this->payload = [
        'name' => 'Seed',
        'url' => 'https://seed.test',
        'timezone' => 'UTC',
        'environment' => 'production',
        'mail_from_address' => 'hello@seed.test',
        'mail_from_name' => 'Seed',
    ];
});

test('guests cannot view application settings', function () {
    $this->get(route('application.edit'))->assertRedirect(route('login'));
});

test('non administrators cannot view application settings', function () {
    $this->actingAs($this->member)
        ->get(route('application.edit'))
        ->assertForbidden();
});

test('administrators can view application settings and the locked database', function () {
    Setting::query()->create(['key' => 'app.name', 'value' => 'Seeded App']);

    $this->actingAs($this->admin)
        ->get(route('application.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/application')
            ->where('settings.name', 'Seeded App')
            ->where('database.locked', true)
            ->has('warnings')
            ->has('cron'));
});

test('administrators can update application settings', function () {
    $this->actingAs($this->admin)
        ->post(route('application.update'), [
            ...$this->payload,
            'name' => 'Updated Seed',
            'timezone' => 'America/New_York',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    expect(Setting::query()->where('key', 'app.name')->value('value'))
        ->toBe('Updated Seed');
    expect(Setting::query()->where('key', 'app.timezone')->value('value'))
        ->toBe('America/New_York');
});

test('database connection values are ignored by the settings endpoint', function () {
    Setting::query()->create([
        'key' => 'install.database_connection',
        'value' => 'sqlite',
    ]);

    $originalHost = config('database.connections.mysql.host');
    $originalDefault = config('database.default');

    $this->actingAs($this->admin)
        ->post(route('application.update'), [
            ...$this->payload,
            'db_connection' => 'pgsql',
            'db_host' => 'evil.example.com',
            'db_database' => 'stolen',
            'db_username' => 'root',
            'db_password' => 'secret',
            'database' => 'stolen',
        ])
        ->assertSessionHasNoErrors();

    expect(config('database.connections.mysql.host'))->toBe($originalHost);
    expect(config('database.default'))->toBe($originalDefault);
    expect(Setting::query()->where('key', 'install.database_connection')->value('value'))
        ->toBe('sqlite');
});

test('environment changes are ignored by the settings endpoint', function () {
    $originalEnvironment = app()->environment();

    $this->actingAs($this->admin)
        ->post(route('application.update'), [
            ...$this->payload,
            'environment' => 'local',
        ])
        ->assertSessionHasNoErrors();

    expect(app()->environment())->toBe($originalEnvironment);
    expect(Setting::query()->where('key', 'app.environment')->exists())->toBeFalse();
});

test('administrators can upload a logo and favicon', function () {
    $this->actingAs($this->admin)
        ->post(route('application.update'), [
            ...$this->payload,
            'logo' => UploadedFile::fake()->create('logo.png', 20, 'image/png'),
            'favicon' => UploadedFile::fake()->create('favicon.png', 10, 'image/png'),
        ])
        ->assertSessionHasNoErrors();

    $logo = Setting::query()->where('key', 'app.logo_path')->value('value');
    $favicon = Setting::query()->where('key', 'app.favicon_path')->value('value');

    expect($logo)->toStartWith('branding/');
    expect($favicon)->toStartWith('branding/');

    Storage::disk('public')->assertExists($logo);
    Storage::disk('public')->assertExists($favicon);
});

test('administrators can remove the current logo', function () {
    $this->actingAs($this->admin)
        ->post(route('application.update'), [
            ...$this->payload,
            'logo' => UploadedFile::fake()->create('logo.png', 20, 'image/png'),
        ]);

    $logo = Setting::query()->where('key', 'app.logo_path')->value('value');

    $this->actingAs($this->admin)
        ->post(route('application.update'), [
            ...$this->payload,
            'remove_logo' => true,
        ])
        ->assertSessionHasNoErrors();

    expect(Setting::query()->where('key', 'app.logo_path')->exists())->toBeFalse();
    Storage::disk('public')->assertMissing($logo);
});
