<?php

use App\Events\UserPasswordChanged;
use App\Listeners\SendPasswordChangedNotification;
use App\Models\User;
use App\Notifications\PasswordChangedNotification;
use Illuminate\Support\Facades\Notification;

test('a password changed notification is sent with the source', function () {
    Notification::fake();

    $user = User::factory()->create();

    (new SendPasswordChangedNotification)->handle(new UserPasswordChanged($user, 'reset'));

    Notification::assertSentTo(
        $user,
        PasswordChangedNotification::class,
        fn (PasswordChangedNotification $notification) => $notification->source === 'reset',
    );
});

test('the password changed notification reflects the settings source', function () {
    Notification::fake();

    $user = User::factory()->create();

    (new SendPasswordChangedNotification)->handle(new UserPasswordChanged($user, 'settings'));

    Notification::assertSentTo(
        $user,
        PasswordChangedNotification::class,
        fn (PasswordChangedNotification $notification) => $notification->source === 'settings',
    );
});
