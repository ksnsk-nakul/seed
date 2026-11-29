<?php

use App\Events\UserDeleted;
use App\Events\UserPasswordChanged;
use App\Events\UserProfileUpdated;
use App\Events\UserRegistered;
use App\Models\User;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Password;
use Laravel\Fortify\Features;

test('registering a user dispatches the user registered event', function () {
    $this->skipUnlessFortifyHas(Features::registration());

    Event::fake([UserRegistered::class]);

    $this->post(route('register.store'), [
        'name' => 'New User',
        'email' => 'new-user@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertRedirect(route('dashboard', absolute: false));

    Event::assertDispatched(
        UserRegistered::class,
        fn (UserRegistered $event) => $event->user->email === 'new-user@example.com',
    );
});

test('resetting a password dispatches the password changed event', function () {
    $this->skipUnlessFortifyHas(Features::resetPasswords());

    $user = User::factory()->create();

    $token = Password::broker()->createToken($user);

    Event::fake([UserPasswordChanged::class]);

    $this->post(route('password.update'), [
        'token' => $token,
        'email' => $user->email,
        'password' => 'new-password',
        'password_confirmation' => 'new-password',
    ])->assertSessionHasNoErrors();

    Event::assertDispatched(
        UserPasswordChanged::class,
        fn (UserPasswordChanged $event) => $event->user->is($user) && $event->source === 'reset',
    );
});

test('changing the password from settings dispatches the password changed event', function () {
    $user = User::factory()->create();

    Event::fake([UserPasswordChanged::class]);

    $this->actingAs($user)
        ->put(route('user-password.update'), [
            'current_password' => 'password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])
        ->assertSessionHasNoErrors();

    Event::assertDispatched(
        UserPasswordChanged::class,
        fn (UserPasswordChanged $event) => $event->user->is($user) && $event->source === 'settings',
    );
});

test('updating a profile dispatches the profile updated event with the changed attributes', function () {
    $user = User::factory()->create();

    $originalName = $user->name;
    $originalEmail = $user->email;

    Event::fake([UserProfileUpdated::class]);

    $this->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => 'Updated Name',
            'email' => 'updated@example.com',
        ])
        ->assertSessionHasNoErrors();

    Event::assertDispatched(UserProfileUpdated::class, function (UserProfileUpdated $event) use ($user, $originalName, $originalEmail) {
        return $event->user->is($user)
            && $event->changes['name']['from'] === $originalName
            && $event->changes['name']['to'] === 'Updated Name'
            && $event->changes['email']['from'] === $originalEmail
            && $event->changes['email']['to'] === 'updated@example.com';
    });
});

test('updating a profile without changes does not dispatch the profile updated event', function () {
    $user = User::factory()->create();

    Event::fake([UserProfileUpdated::class]);

    $this->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
        ])
        ->assertSessionHasNoErrors();

    Event::assertNotDispatched(UserProfileUpdated::class);
});

test('deleting an account dispatches the user deleted event', function () {
    $user = User::factory()->create();

    Event::fake([UserDeleted::class]);

    $this->actingAs($user)
        ->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertSessionHasNoErrors();

    Event::assertDispatched(
        UserDeleted::class,
        fn (UserDeleted $event) => $event->user->is($user),
    );
});
