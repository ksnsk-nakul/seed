<?php

namespace App\Listeners;

use App\Events\UserDeleted;
use App\Events\UserPasswordChanged;
use App\Events\UserProfileUpdated;
use App\Events\UserRegistered;
use Illuminate\Support\Facades\Log;

/**
 * Writes a single, structured audit entry for every user lifecycle event.
 */
final class LogUserActivity
{
    public function handle(
        UserRegistered|UserPasswordChanged|UserProfileUpdated|UserDeleted $event,
    ): void {
        $context = [
            'event' => class_basename($event),
            'user_id' => $event->user->getKey(),
            'email' => $event->user->email,
        ];

        if ($event instanceof UserPasswordChanged) {
            $context['source'] = $event->source;
        }

        if ($event instanceof UserProfileUpdated) {
            $context['changed'] = array_keys($event->changes);
        }

        Log::info('user.activity', $context);
    }
}
