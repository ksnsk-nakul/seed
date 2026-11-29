<?php

namespace App\Actions\Users;

use App\Events\UserDeleted;
use App\Models\User;

final class DeleteUserAccount
{
    public function delete(User $user): void
    {
        $user->delete();

        UserDeleted::dispatch($user);
    }
}
