<?php

namespace App\Events;

use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Fired after a user's password has been changed, whatever the entry point.
 */
final class UserPasswordChanged
{
    use Dispatchable, SerializesModels;

    /**
     * @param  string  $source  Where the change came from: "reset" or "settings".
     */
    public function __construct(
        public User $user,
        public string $source = 'settings',
    ) {}
}
