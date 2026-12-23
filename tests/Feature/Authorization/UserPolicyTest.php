<?php

use App\Models\User;
use Illuminate\Support\Facades\Gate;

test('user can view their own account', function () {
    $user = User::factory()->create();

    expect(Gate::forUser($user)->allows('view', $user))->toBeTrue();
});

test('user cannot view another users account', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    expect(Gate::forUser($user)->denies('view', $otherUser))->toBeTrue();
});

test('user can update their own account', function () {
    $user = User::factory()->create();

    expect(Gate::forUser($user)->allows('update', $user))->toBeTrue();
});

test('user cannot update another users account', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    expect(Gate::forUser($user)->denies('update', $otherUser))->toBeTrue();
});

test('user can delete their own account', function () {
    $user = User::factory()->create();

    expect(Gate::forUser($user)->allows('delete', $user))->toBeTrue();
});

test('user cannot delete another users account', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    expect(Gate::forUser($user)->denies('delete', $otherUser))->toBeTrue();
});
