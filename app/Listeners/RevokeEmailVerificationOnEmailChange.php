<?php

namespace App\Listeners;

use App\Events\UserProfileUpdated;

final class RevokeEmailVerificationOnEmailChange
{
    public function handle(UserProfileUpdated $event): void
    {
        if (! array_key_exists('email', $event->changes)) {
            return;
        }

        $user = $event->user;

        $user->forceFill(['email_verified_at' => null])->saveQuietly();

        $user->sendEmailVerificationNotification();
    }
}
