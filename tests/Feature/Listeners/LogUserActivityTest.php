<?php

use App\Events\UserDeleted;
use App\Events\UserPasswordChanged;
use App\Events\UserProfileUpdated;
use App\Events\UserRegistered;
use App\Listeners\LogUserActivity;
use App\Models\User;
use Illuminate\Support\Facades\Log;

test('registration is written to the activity log', function () {
    $user = User::factory()->create();

    Log::spy();

    (new LogUserActivity)->handle(new UserRegistered($user));

    Log::shouldHaveReceived('info')
        ->once()
        ->withArgs(fn (string $message, array $context) => $message === 'user.activity'
            && $context['event'] === 'UserRegistered'
            && $context['user_id'] === $user->id);
});

test('password changes are logged with their source', function () {
    $user = User::factory()->create();

    Log::spy();

    (new LogUserActivity)->handle(new UserPasswordChanged($user, 'reset'));

    Log::shouldHaveReceived('info')
        ->once()
        ->withArgs(fn (string $message, array $context) => $context['event'] === 'UserPasswordChanged'
            && $context['source'] === 'reset');
});

test('profile updates are logged with the changed attributes', function () {
    $user = User::factory()->create();

    Log::spy();

    (new LogUserActivity)->handle(new UserProfileUpdated($user, [
        'name' => ['from' => 'Old', 'to' => 'New'],
        'email' => ['from' => 'old@example.com', 'to' => 'new@example.com'],
    ]));

    Log::shouldHaveReceived('info')
        ->once()
        ->withArgs(fn (string $message, array $context) => $context['event'] === 'UserProfileUpdated'
            && $context['changed'] === ['name', 'email']);
});

test('account deletion is written to the activity log', function () {
    $user = User::factory()->create();

    $user->delete();

    Log::spy();

    (new LogUserActivity)->handle(new UserDeleted($user));

    Log::shouldHaveReceived('info')
        ->once()
        ->withArgs(fn (string $message, array $context) => $context['event'] === 'UserDeleted'
            && $context['user_id'] === $user->id);
});
