<?php

namespace App\Events;

use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Fired after a new account has been persisted.
 */
final class UserRegistered
{
    use Dispatchable, SerializesModels;

    public function __construct(public User $user) {}
}
