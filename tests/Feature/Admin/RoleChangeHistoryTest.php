<?php

use App\Enums\UserRole;
use App\Models\RoleChange;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('changing a role from the admin page is recorded', function () {
    $admin = User::factory()->create(['role' => UserRole::ADMIN]);
    $target = User::factory()->create();

    $this->actingAs($admin)
        ->patch(route('admin.users.role.update', $target), ['role' => 'manager', 'password' => 'password'])
        ->assertSessionHasNoErrors();

    $change = RoleChange::sole();

    expect($change->actor_id)->toBe($admin->id);
    expect($change->user_id)->toBe($target->id);
    expect($change->from_role)->toBe(UserRole::USER);
    expect($change->to_role)->toBe(UserRole::MANAGER);
    expect($change->created_at)->not->toBeNull();
});

test('changing a role from the terminal is recorded without an actor', function () {
    $target = User::factory()->create();

    $this->artisan('user:role', ['email' => $target->email, 'role' => 'admin'])->assertSuccessful();

    expect(RoleChange::sole()->actor_id)->toBeNull();
});

test('rejected and unchanged roles are not recorded', function () {
    $target = User::factory()->create();
    $this->actingAs(User::factory()->create(['role' => UserRole::ADMIN]));

    $this->patch(route('admin.users.role.update', $target), ['role' => 'admin', 'password' => 'wrong']);
    $this->patch(route('admin.users.role.update', $target), ['role' => 'user', 'password' => 'password']);

    expect(RoleChange::count())->toBe(0);
});

test('the role is not changed when the history cannot be saved', function () {
    $target = User::factory()->create();
    RoleChange::creating(fn () => throw new RuntimeException('history failed'));

    $this->actingAs(User::factory()->create(['role' => UserRole::ADMIN]))
        ->patch(route('admin.users.role.update', $target), ['role' => 'admin', 'password' => 'password'])
        ->assertServerError();

    expect($target->refresh()->role)->toBe(UserRole::USER);
});

test('admins can see the history, including deleted accounts', function () {
    $admin = User::factory()->create(['role' => UserRole::ADMIN]);
    $deleted = User::factory()->create();
    RoleChange::create(['actor_id' => null, 'user_id' => $admin->id, 'from_role' => 'user', 'to_role' => 'admin']);
    RoleChange::create(['actor_id' => $admin->id, 'user_id' => $deleted->id, 'from_role' => 'user', 'to_role' => 'manager']);
    $deleted->delete();

    $this->actingAs($admin)
        ->get(route('admin.role-changes.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/role-changes/Index')
            ->where('changes.total', 2)
            ->where('changes.data.0.actor', $admin->email)
            ->where('changes.data.0.user', "Deleted account #{$deleted->id}")
            ->where('changes.data.1.actor', 'Terminal')
            ->where('changes.data.1.user', $admin->email)
            ->missing('changes.data.0.password')
        );
});

test('only admins can see the history', function () {
    $this->get(route('admin.role-changes.index'))->assertRedirect(route('login'));

    foreach ([UserRole::USER, UserRole::MANAGER] as $role) {
        $this->actingAs(User::factory()->create(['role' => $role]))
            ->get(route('admin.role-changes.index'))
            ->assertForbidden();
    }
});
