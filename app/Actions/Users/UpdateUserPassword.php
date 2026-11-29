<?php

namespace App\Actions\Users;

use App\Events\UserPasswordChanged;
use App\Models\User;

final class UpdateUserPassword
{
    /**
     * @param  string  $source  Where the change came from: "reset" or "settings".
     */
    public function update(User $user, string $password, string $source = 'settings'): void
    {
        $user->forceFill(['password' => $password])->save();

        UserPasswordChanged::dispatch($user, $source);
    }
}
