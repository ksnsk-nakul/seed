<?php

use App\Events\UserProfileUpdated;
use App\Listeners\RevokeEmailVerificationOnEmailChange;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;

test('changing the email address revokes verification and resends the verification email', function () {
    Notification::fake();

    $user = User::factory()->create();

    (new RevokeEmailVerificationOnEmailChange)->handle(new UserProfileUpdated($user, [
        'email' => ['from' => $user->email, 'to' => 'changed@example.com'],
    ]));

    expect($user->fresh()->email_verified_at)->toBeNull();

    Notification::assertSentTo($user, VerifyEmail::class);
});

test('updating other attributes keeps the email verified', function () {
    Notification::fake();

    $user = User::factory()->create();

    (new RevokeEmailVerificationOnEmailChange)->handle(new UserProfileUpdated($user, [
        'name' => ['from' => $user->name, 'to' => 'New Name'],
    ]));

    expect($user->fresh()->email_verified_at)->not->toBeNull();

    Notification::assertNothingSent();
});
