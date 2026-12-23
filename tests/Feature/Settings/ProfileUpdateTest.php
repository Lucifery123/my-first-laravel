<?php

use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

test('profile page is displayed', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get(route('profile.edit'));

    $response->assertOk();
});

test('profile information can be updated', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    $user->refresh();

    expect($user->name)->toBe('Test User');
    expect($user->email)->toBe('test@example.com');
    expect($user->email_verified_at)->toBeNull();
});

test('email is stored in lowercase so the user can still log in', function () {
    $user = User::factory()->create();

    $this
        ->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => 'Test User',
            'email' => 'Test@Example.com',
        ])
        ->assertSessionHasNoErrors();

    expect($user->refresh()->email)->toBe('test@example.com');

    $this->post(route('logout'));

    $this->post(route('login.store'), [
        'email' => 'Test@Example.com',
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($user);
});

test('email must be unique regardless of case', function () {
    User::factory()->create(['email' => 'taken@example.com']);

    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from(route('profile.edit'))
        ->patch(route('profile.update'), [
            'name' => 'Test User',
            'email' => 'Taken@Example.com',
        ]);

    $response
        ->assertSessionHasErrors('email')
        ->assertRedirect(route('profile.edit'));
});

test('email verification status is unchanged when the email address is unchanged', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => 'Test User',
            'email' => $user->email,
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    expect($user->refresh()->email_verified_at)->not->toBeNull();
});

test('user can delete their account', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->delete(route('profile.destroy'), [
            'password' => 'password',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('home'));

    $this->assertGuest();
    expect($user->fresh())->toBeNull();
});

test('correct password must be provided to delete account', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from(route('profile.edit'))
        ->delete(route('profile.destroy'), [
            'password' => 'wrong-password',
        ]);

    $response
        ->assertSessionHasErrors('password')
        ->assertRedirect(route('profile.edit'));

    expect($user->fresh())->not->toBeNull();
});

/**
 * Runs $callback once, just before the first UPDATE of the "users" table.
 */
function beforeFirstUserUpdate(Closure $callback): void
{
    $fired = false;

    DB::beforeExecuting(function (string $query) use (&$fired, $callback) {
        if ($fired || ! preg_match('/^\s*update [`"]?users[`"]?\s/i', $query)) {
            return;
        }

        $fired = true;
        $callback();
    });
}

test('an email taken by another request during a profile update becomes a validation error', function () {
    $user = User::factory()->create(['email' => 'original@example.com']);

    // Another request takes the email after validation has passed but before our update runs.
    beforeFirstUserUpdate(function () {
        DB::table('users')->insert([
            'name' => 'Other Request',
            'email' => 'taken@example.com',
            'password' => 'x',
        ]);
    });

    $this->actingAs($user)
        ->from(route('profile.edit'))
        ->patch(route('profile.update'), [
            'name' => 'Test User',
            'email' => 'taken@example.com',
        ])
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHasErrors('email');

    $this->assertDatabaseHas('users', ['id' => $user->id, 'email' => 'original@example.com']);
    expect(DB::table('users')->where('email', 'taken@example.com')->count())->toBe(1);
});

test('an unrelated unique violation during a profile update is re-thrown unchanged', function () {
    $user = User::factory()->create();

    $original = new UniqueConstraintViolationException(
        'sqlite',
        'update "users"',
        [],
        new Exception('UNIQUE constraint failed: users.some_other_column'),
    );

    beforeFirstUserUpdate(function () use ($original) {
        throw $original;
    });

    $this->withoutExceptionHandling();

    $thrown = null;

    try {
        $this->actingAs($user)->patch(route('profile.update'), [
            'name' => 'Test User',
            'email' => 'unused@example.com',
        ]);
    } catch (Throwable $exception) {
        $thrown = $exception;
    }

    expect($thrown)->toBe($original);
});
