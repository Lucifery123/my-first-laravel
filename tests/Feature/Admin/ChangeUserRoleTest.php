<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\DB;

function adminUser(): User
{
    return User::factory()->create(['role' => UserRole::ADMIN]);
}

test('an admin can change the role of another user', function (UserRole $from, UserRole $to) {
    $target = User::factory()->create(['role' => $from]);

    $this->actingAs(adminUser())
        ->from(route('admin.users.index'))
        ->patch(route('admin.users.role.update', $target), ['role' => $to->value, 'password' => 'password'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.users.index'));

    expect($target->refresh()->role)->toBe($to);
})->with([
    'promote a user' => [UserRole::USER, UserRole::ADMIN],
    'demote an admin' => [UserRole::ADMIN, UserRole::USER],
]);

test('an admin cannot change their own role', function () {
    $admin = adminUser();

    $this->actingAs($admin)
        ->patch(route('admin.users.role.update', $admin), ['role' => 'user', 'password' => 'password'])
        ->assertForbidden();

    expect($admin->refresh()->role)->toBe(UserRole::ADMIN);
});

test('users without the admin role cannot change roles', function (UserRole $role) {
    $target = User::factory()->create();

    $this->actingAs(User::factory()->create(['role' => $role]))
        ->patch(route('admin.users.role.update', $target), ['role' => 'admin', 'password' => 'password'])
        ->assertForbidden();

    expect($target->refresh()->role)->toBe(UserRole::USER);
})->with([
    'regular user' => UserRole::USER,
    'manager' => UserRole::MANAGER,
]);

test('guests and unverified admins cannot change roles', function () {
    $target = User::factory()->create();
    $url = route('admin.users.role.update', $target);
    $input = ['role' => 'admin', 'password' => 'password'];

    $this->patch($url, $input)->assertRedirect(route('login'));

    $this->actingAs(User::factory()->unverified()->create(['role' => UserRole::ADMIN]))
        ->patch($url, $input)
        ->assertRedirect(route('verification.notice'));

    expect($target->refresh()->role)->toBe(UserRole::USER);
});

test('a wrong password or unknown role is rejected', function (array $input, string $field) {
    $target = User::factory()->create();

    $this->actingAs(adminUser())
        ->patch(route('admin.users.role.update', $target), $input)
        ->assertSessionHasErrors($field);

    expect($target->refresh()->role)->toBe(UserRole::USER);
})->with([
    'wrong password' => [['role' => 'admin', 'password' => 'wrong'], 'password'],
    'missing password' => [['role' => 'admin'], 'password'],
    'unknown role' => [['role' => 'superadmin', 'password' => 'password'], 'role'],
]);

test('an admin who was just demoted by another request cannot change roles', function () {
    $admin = adminUser();
    $target = adminUser();
    $fired = false;

    // Demote the acting admin after authorization, just before the accounts are locked.
    DB::beforeExecuting(function (string $query) use (&$fired, $admin) {
        if ($fired || ! preg_match('/^\s*select .* from [`"]?users[`"]? where .* in \(/i', $query)) {
            return;
        }

        $fired = true;
        DB::table('users')->where('id', $admin->id)->update(['role' => 'user']);
    });

    $this->actingAs($admin)
        ->patch(route('admin.users.role.update', $target), ['role' => 'user', 'password' => 'password'])
        ->assertForbidden();

    expect($fired)->toBeTrue();
    expect($target->refresh()->role)->toBe(UserRole::ADMIN);
});

test('role changes allow 6 requests per minute then return 429', function () {
    $target = User::factory()->create();
    $this->actingAs(adminUser());

    for ($i = 0; $i < 6; $i++) {
        $this->patch(route('admin.users.role.update', $target), ['role' => 'admin', 'password' => 'wrong'])
            ->assertStatus(302);
    }

    $this->patch(route('admin.users.role.update', $target), ['role' => 'admin', 'password' => 'password'])
        ->assertStatus(429);

    expect($target->refresh()->role)->toBe(UserRole::USER);
});
