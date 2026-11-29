<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->admin = User::factory()->create(['is_admin' => true]);
    $this->member = User::factory()->create(['is_admin' => false]);
});

test('guests cannot view system settings', function () {
    $this->get(route('system.edit'))->assertRedirect(route('login'));
});

test('non administrators cannot view system settings', function () {
    $this->actingAs($this->member)
        ->get(route('system.edit'))
        ->assertForbidden();
});

test('administrators can view drivers and the scheduler entry', function () {
    $this->actingAs($this->admin)
        ->get(route('system.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/system')
            ->has('drivers.database')
            ->has('drivers.cache')
            ->has('cron')
            ->has('installed.php'));
});

test('administrators can clear the application cache', function () {
    $this->actingAs($this->admin)
        ->post(route('system.clear', ['action' => 'cache']))
        ->assertRedirect()
        ->assertSessionHasNoErrors();
});

test('unknown system actions are rejected', function () {
    $this->actingAs($this->admin)
        ->post('/settings/system/not-a-command')
        ->assertNotFound();
});
