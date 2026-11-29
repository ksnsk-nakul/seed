<?php

namespace App\Actions\Users;

use App\Events\UserProfileUpdated;
use App\Models\User;

final class UpdateUserProfile
{
    /**
     * Persist profile changes and announce the attributes that actually changed.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function update(User $user, array $attributes): User
    {
        $user->fill($attributes);

        $changes = [];

        foreach ($user->getDirty() as $attribute => $value) {
            $changes[$attribute] = [
                'from' => $user->getOriginal($attribute),
                'to' => $value,
            ];
        }

        $user->save();

        if ($changes !== []) {
            UserProfileUpdated::dispatch($user, $changes);
        }

        return $user;
    }
}
