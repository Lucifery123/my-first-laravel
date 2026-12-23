<?php

use App\Enums\UserRole;
use App\Models\User;

test('the command can make an existing user an admin', function () {
    $user = User::factory()->create(['email' => 'owner@example.com']);
    $other = User::factory()->create();

    $this->artisan('user:role', ['email' => 'Owner@Example.com', 'role' => 'admin'])
        ->assertSuccessful();

    expect($user->refresh()->role)->toBe(UserRole::ADMIN);
    expect($other->refresh()->role)->toBe(UserRole::USER);
});

test('the command can remove the admin role', function () {
    $admin = User::factory()->create(['role' => UserRole::ADMIN]);

    $this->artisan('user:role', ['email' => $admin->email, 'role' => 'user'])
        ->assertSuccessful();

    expect($admin->refresh()->role)->toBe(UserRole::USER);
});

test('the command rejects an unknown role', function () {
    $user = User::factory()->create();

    $this->artisan('user:role', ['email' => $user->email, 'role' => 'superadmin'])
        ->expectsOutputToContain('Invalid role')
        ->assertFailed();

    expect($user->refresh()->role)->toBe(UserRole::USER);
});

test('the command does not create a user when the email is unknown', function () {
    $this->artisan('user:role', ['email' => 'missing@example.com', 'role' => 'admin'])
        ->expectsOutputToContain('No user was found')
        ->assertFailed();

    expect(User::count())->toBe(0);
});
