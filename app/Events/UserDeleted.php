<?php

namespace App\Events;

use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Fired after an account has been deleted.
 *
 * Listeners for this event must run synchronously because the model no longer
 * exists once the request (or job) that deleted it has finished.
 */
final class UserDeleted
{
    use Dispatchable, SerializesModels;

    public function __construct(public User $user) {}
}
