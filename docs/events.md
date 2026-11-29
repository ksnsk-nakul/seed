# Event catalogue

All events live in `app/Events`. Listeners are discovered automatically from
`app/Listeners`.

## `UserRegistered`

Dispatched by `App\Actions\Fortify\CreateNewUser` after the account is created.

| Listener                  | Queue | Effect                                         |
| ------------------------- | ----- | ---------------------------------------------- |
| `SendWelcomeNotification` | yes   | Sends `WelcomeNotification` by mail.           |
| `LogUserActivity`         | no    | Writes `user.activity` to the application log. |

## `UserPasswordChanged`

Dispatched by `App\Actions\Users\UpdateUserPassword`, which is used by both the
forgot-password flow (`App\Actions\Fortify\ResetUserPassword`) and the account
settings page (`App\Http\Controllers\Settings\SecurityController`).

| Listener                          | Queue | Effect                                                      |
| --------------------------------- | ----- | ----------------------------------------------------------- |
| `SendPasswordChangedNotification` | yes   | Sends `PasswordChangedNotification` with the change source. |
| `LogUserActivity`                 | no    | Writes `user.activity` including the source.                |

`source` is `reset` for the forgot-password flow and `settings` for an
authenticated password change.

## `UserProfileUpdated`

Dispatched by `App\Actions\Users\UpdateUserProfile` with the attributes that
actually changed:

```php
[
    'email' => ['from' => 'old@example.com', 'to' => 'new@example.com'],
]
```

| Listener                               | Queue | Effect                                                                                |
| -------------------------------------- | ----- | ------------------------------------------------------------------------------------- |
| `RevokeEmailVerificationOnEmailChange` | no    | Clears `email_verified_at` and resends the verification email when the email changed. |
| `LogUserActivity`                      | no    | Writes `user.activity` with the changed attribute names.                              |

## `UserDeleted`

Dispatched by `App\Actions\Users\DeleteUserAccount` after the account is deleted.

| Listener          | Queue | Effect                                       |
| ----------------- | ----- | -------------------------------------------- |
| `LogUserActivity` | no    | Writes `user.activity` for the deleted user. |

Listeners for this event must be synchronous: the model no longer exists once a
queued job would run.

## Audit log format

`LogUserActivity` writes one structured entry per event:

```json
{
    "event": "UserPasswordChanged",
    "user_id": 42,
    "email": "user@example.com",
    "source": "reset"
}
```

Profile updates also include `"changed": ["name", "email"]`. The message is
always `user.activity`, which makes it easy to filter in a log aggregator.
