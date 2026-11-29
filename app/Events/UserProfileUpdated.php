<?php

namespace App\Events;

use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Fired after profile attributes have been persisted.
 */
final class UserProfileUpdated
{
    use Dispatchable, SerializesModels;

    /**
     * @param  array<string, array{from: mixed, to: mixed}>  $changes  Attributes that actually changed.
     */
    public function __construct(
        public User $user,
        public array $changes,
    ) {}
}
