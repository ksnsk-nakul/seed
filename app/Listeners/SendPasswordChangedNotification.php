<?php

namespace App\Listeners;

use App\Events\UserPasswordChanged;
use App\Notifications\PasswordChangedNotification;
use Illuminate\Contracts\Queue\ShouldQueue;

final class SendPasswordChangedNotification implements ShouldQueue
{
    public function handle(UserPasswordChanged $event): void
    {
        $event->user->notify(new PasswordChangedNotification($event->source));
    }
}
