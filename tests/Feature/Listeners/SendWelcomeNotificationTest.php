<?php

use App\Events\UserRegistered;
use App\Listeners\SendWelcomeNotification;
use App\Models\User;
use App\Notifications\WelcomeNotification;
use Illuminate\Support\Facades\Notification;

test('a welcome notification is sent when a user registers', function () {
    Notification::fake();

    $user = User::factory()->create();

    (new SendWelcomeNotification)->handle(new UserRegistered($user));

    Notification::assertSentTo($user, WelcomeNotification::class);
});

test('registration sends the welcome notification end to end', function () {
    Notification::fake();

    $this->post(route('register.store'), [
        'name' => 'Welcome User',
        'email' => 'welcome@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $user = User::where('email', 'welcome@example.com')->firstOrFail();

    Notification::assertSentTo($user, WelcomeNotification::class);
});
