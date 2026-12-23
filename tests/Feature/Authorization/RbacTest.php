<?php

use App\Actions\Fortify\CreateNewUser;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    Route::middleware(['auth', 'role:admin'])
        ->get('/_rbac/admin', fn () => response('admin'));

    Route::middleware(['auth', 'role:admin,manager'])
        ->get('/_rbac/management', fn () => response('management'));

    Route::middleware(['auth', 'role:admin,manager,user'])
        ->get('/_rbac/allowed-users', fn () => response('allowed'));
});

it('allows an admin to access admin routes', function () {
    $admin = User::factory()->create([
        'role' => UserRole::ADMIN,
    ]);

    $this->actingAs($admin)
        ->get('/_rbac/admin')
        ->assertOk()
        ->assertSeeText('admin');
});

it('denies a manager access to admin-only routes', function () {
    $manager = User::factory()->create([
        'role' => UserRole::MANAGER,
    ]);

    $this->actingAs($manager)
        ->get('/_rbac/admin')
        ->assertForbidden();
});

it('denies a regular user access to admin-only routes', function () {
    $user = User::factory()->create([
        'role' => UserRole::USER,
    ]);

    $this->actingAs($user)
        ->get('/_rbac/admin')
        ->assertForbidden();
});

it('allows admins and managers to access management routes', function () {
    $admin = User::factory()->create([
        'role' => UserRole::ADMIN,
    ]);

    $manager = User::factory()->create([
        'role' => UserRole::MANAGER,
    ]);

    $this->actingAs($admin)
        ->get('/_rbac/management')
        ->assertOk();

    $this->actingAs($manager)
        ->get('/_rbac/management')
        ->assertOk();
});

it('denies regular users access to management routes', function () {
    $user = User::factory()->create([
        'role' => UserRole::USER,
    ]);

    $this->actingAs($user)
        ->get('/_rbac/management')
        ->assertForbidden();
});

it('allows all three roles to access permitted user routes', function () {
    foreach (UserRole::cases() as $role) {
        $user = User::factory()->create([
            'role' => $role,
        ]);

        $this->actingAs($user)
            ->get('/_rbac/allowed-users')
            ->assertOk();
    }
});

it('redirects guests to login when accessing protected routes', function () {
    $this->get('/_rbac/admin')
        ->assertRedirect(route('login'));
});

it('does not allow public registration to assign an admin role', function () {
    $user = app(CreateNewUser::class)->create([
        'name' => 'Test User',
        'email' => 'rbac-test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'role' => 'admin',
    ]);

    expect($user->refresh()->role)->toBe(UserRole::USER);
});

it('does not allow a regular user to change their role through profile update', function () {
    $user = User::factory()->create([
        'role' => UserRole::USER,
    ]);

    $this->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'role' => 'admin',
        ])
        ->assertRedirect(route('profile.edit'));

    expect($user->refresh()->role)->toBe(UserRole::USER);
});
