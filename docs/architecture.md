# Architecture

## Layers

| Layer         | Location            | Responsibility                                                         |
| ------------- | ------------------- | ---------------------------------------------------------------------- |
| HTTP          | `app/Http`          | Validate input, authorise, render Inertia pages, return responses.     |
| Actions       | `app/Actions`       | Execute one use case and persist its result.                           |
| Events        | `app/Events`        | Describe a fact that has already happened. Immutable and serialisable. |
| Listeners     | `app/Listeners`     | React to events: send mail, write audit entries, update state.         |
| Notifications | `app/Notifications` | Format outgoing messages.                                              |

The rule of thumb:

- A controller may call an action, but must not contain business rules.
- An action may persist data and dispatch an event, but must not send mail or
  perform other side effects directly.
- A listener may perform side effects, but must not contain the core use case.
- A notification may format a message, but must not decide when to send it.

## Request flow

Registration is a good example:

```text
POST /register
  └── Laravel Fortify
      └── CreateNewUser (action)          validates and creates the user
          └── UserRegistered (event)
              ├── SendWelcomeNotification (queued listener)
              │   └── WelcomeNotification (mail)
              └── LogUserActivity (listener)
                  └── Log::info('user.activity', ...)
```

The same shape is used for password changes, profile updates, and account
deletion.

## Event discovery

Listeners in `app/Listeners` are registered automatically. Laravel inspects the
first parameter of every public `handle*` method:

```php
final class SendWelcomeNotification implements ShouldQueue
{
    public function handle(UserRegistered $event): void
    {
        $event->user->notify(new WelcomeNotification);
    }
}
```

A listener may handle more than one event with a union type:

```php
public function handle(UserRegistered|UserDeleted $event): void
{
    // ...
}
```

No `EventServiceProvider` registration is required. If you add a listener
outside `app/Listeners`, register it in a service provider or move it into the
discovered directory.

## Queueing

Listeners that send mail implement `Illuminate\Contracts\Queue\ShouldQueue`, so
the HTTP request is not blocked by the mail transport. In tests the queue
connection is `sync`, which means the listener runs inline and is easy to assert
against.

`LogUserActivity` is intentionally synchronous. Audit entries should be written
before the response is returned, and the listener must observe the state at the
moment the event happened.

## Adding an event

1. Create the event in `app/Events` with the `Dispatchable` and
   `SerializesModels` traits.
2. Dispatch it from the action that performs the use case.
3. Create one or more listeners in `app/Listeners` that type-hint the event.
4. Add the event to the catalogue in [events.md](events.md).
5. Test the dispatch with `Event::fake()` and test each listener directly with
   `Notification::fake()` or `Log::spy()`.

Example:

```php
// app/Events/UserInvited.php
final class UserInvited
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public User $user,
        public User $invitedBy,
    ) {}
}
```

```php
// app/Actions/Users/InviteUser.php
final class InviteUser
{
    public function invite(User $invitedBy, array $attributes): User
    {
        $user = User::create($attributes);

        UserInvited::dispatch($user, $invitedBy);

        return $user;
    }
}
```

```php
// app/Listeners/SendInvitationNotification.php
final class SendInvitationNotification implements ShouldQueue
{
    public function handle(UserInvited $event): void
    {
        $event->user->notify(new InvitationNotification($event->invitedBy));
    }
}
```

## Error handling

Queued listeners retry according to the queue worker configuration
(`--tries=3` in `docker-compose.yml`). A listener that must not be retried
should implement `ShouldBeUnique` or handle idempotency explicitly.

Events are dispatched after the database write. If an action is wrapped in a
transaction, use `DB::afterCommit()` or implement
`Illuminate\Contracts\Events\ShouldDispatchAfterCommit` on the event so listeners
never observe uncommitted state.
