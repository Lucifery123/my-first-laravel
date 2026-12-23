<?php

use App\Enums\UserRole;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected to the login page', function () {
    $this->get(route('admin.users.index'))
        ->assertRedirect(route('login'));
});

test('users without the admin role cannot see the user list', function (UserRole $role) {
    $this->actingAs(User::factory()->create(['role' => $role]))
        ->get(route('admin.users.index'))
        ->assertForbidden();
})->with([
    'regular user' => UserRole::USER,
    'manager' => UserRole::MANAGER,
]);

test('an admin with an unverified email cannot see the user list', function () {
    $this->actingAs(User::factory()->unverified()->create(['role' => UserRole::ADMIN]))
        ->get(route('admin.users.index'))
        ->assertRedirect(route('verification.notice'));
});

test('an admin sees only the intended user fields', function () {
    $admin = User::factory()->withTwoFactor()->create(['role' => UserRole::ADMIN]);

    $this->actingAs($admin)
        ->get(route('admin.users.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/users/Index')
            ->where('users.total', 1)
            ->where('users.data.0', [
                'id' => $admin->id,
                'name' => $admin->name,
                'email' => $admin->email,
                'role' => 'admin',
                'verified' => true,
                'joined' => $admin->created_at->toDateString(),
            ])
        );
});

test('the user list is split into pages of 15', function () {
    $admin = User::factory()->create(['role' => UserRole::ADMIN]);
    User::factory()->count(15)->create();

    $this->actingAs($admin)
        ->get(route('admin.users.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('users.data', 15)
            ->where('users.last_page', 2)
        );

    $this->actingAs($admin)
        ->get(route('admin.users.index', ['page' => 2]))
        ->assertInertia(fn (Assert $page) => $page->has('users.data', 1));
});
