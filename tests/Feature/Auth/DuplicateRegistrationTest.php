<?php

use App\Actions\Fortify\CreateNewUser;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Features;

function registrationInput(string $email): array
{
    return [
        'name' => 'New User',
        'email' => $email,
        'password' => 'password',
        'password_confirmation' => 'password',
    ];
}

/**
 * Runs $callback once, just before the first INSERT into "users".
 * The listener lives on this test's own database connection, so it is
 * discarded with the test and never changes the User model's event dispatcher.
 */
function beforeFirstUserInsert(Closure $callback): void
{
    $fired = false;

    DB::beforeExecuting(function (string $query) use (&$fired, $callback) {
        // Matches the users table with or without quotes: "users" (SQLite, PostgreSQL) or `users` (MySQL).
        if ($fired || ! preg_match('/^\s*insert into [`"]?users[`"]?\s/i', $query)) {
            return;
        }

        $fired = true; // set first, so the nested insert below does not re-trigger this
        $callback();
    });
}

test('a new user can still register through the action', function () {
    $user = app(CreateNewUser::class)->create(registrationInput('fresh@example.com'));

    expect($user->exists)->toBeTrue();
    expect(DB::table('users')->where('email', 'fresh@example.com')->count())->toBe(1);
});

test('a duplicate email that wins a race becomes a validation error on the email field', function () {
    // Simulate another request inserting the same email after validation has passed
    // but before this request's insert runs.
    beforeFirstUserInsert(function () {
        DB::table('users')->insert([
            'name' => 'Other Request',
            'email' => 'race@example.com',
            'password' => 'x',
        ]);
    });

    $thrown = null;

    try {
        app(CreateNewUser::class)->create(registrationInput('race@example.com'));
    } catch (ValidationException $exception) {
        $thrown = $exception;
    }

    expect($thrown)->not->toBeNull();
    expect($thrown->errors())->toHaveKey('email');
    expect(DB::table('users')->where('email', 'race@example.com')->count())->toBe(1);
});

test('an unrelated unique violation is re-thrown unchanged', function () {
    // A unique violation whose email does not exist must not be turned into a validation error.
    $original = new UniqueConstraintViolationException(
        'sqlite',
        'insert into "users"',
        [],
        new Exception('UNIQUE constraint failed: users.some_other_column'),
    );

    beforeFirstUserInsert(function () use ($original) {
        throw $original;
    });

    $thrown = null;

    try {
        app(CreateNewUser::class)->create(registrationInput('unrelated@example.com'));
    } catch (Throwable $exception) {
        $thrown = $exception;
    }

    expect($thrown)->toBe($original);
    expect($thrown)->not->toBeInstanceOf(ValidationException::class);
});

test('an unrelated database error is re-thrown unchanged', function () {
    $original = new QueryException(
        'sqlite',
        'insert into "users"',
        [],
        new Exception('disk I/O error'),
    );

    beforeFirstUserInsert(function () use ($original) {
        throw $original;
    });

    $thrown = null;

    try {
        app(CreateNewUser::class)->create(registrationInput('ioerror@example.com'));
    } catch (Throwable $exception) {
        $thrown = $exception;
    }

    expect($thrown)->toBe($original);
    expect($thrown)->not->toBeInstanceOf(ValidationException::class);
});

test('POST /register returns an email validation error and does not duplicate the user on a race', function () {
    $this->skipUnlessFortifyHas(Features::registration());

    // Another request registers the same email after validation has passed.
    beforeFirstUserInsert(function () {
        DB::table('users')->insert([
            'name' => 'Other Request',
            'email' => 'http-race@example.com',
            'password' => 'x',
        ]);
    });

    $response = $this->post(route('register.store'), [
        'name' => 'New User',
        'email' => 'http-race@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertRedirect();
    $response->assertSessionHasErrors('email');
    $this->assertGuest();
    expect(DB::table('users')->where('email', 'http-race@example.com')->count())->toBe(1);
});
