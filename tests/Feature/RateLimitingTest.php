<?php

use App\Models\User;

test('/hello allows 30 requests per minute then returns 429 with Retry-After', function () {
    for ($i = 0; $i < 30; $i++) {
        $this->get('/hello')->assertOk();
    }

    $this->get('/hello')
        ->assertStatus(429)
        ->assertHeader('Retry-After');
});

test('profile update allows 10 requests per minute per user then returns 429', function () {
    $user = User::factory()->create();

    for ($i = 0; $i < 10; $i++) {
        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => 'Test User',
                'email' => $user->email,
            ])
            ->assertRedirect(route('profile.edit'));
    }

    $this->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => 'Test User',
            'email' => $user->email,
        ])
        ->assertStatus(429)
        ->assertHeader('Retry-After');
});

test('profile delete allows 10 requests per minute per user then returns 429', function () {
    $user = User::factory()->create();

    // Wrong password fails validation, so the account is never deleted by this test.
    for ($i = 0; $i < 10; $i++) {
        $this->actingAs($user)
            ->delete(route('profile.destroy'), ['password' => 'wrong-password'])
            ->assertStatus(302);
    }

    $this->actingAs($user)
        ->delete(route('profile.destroy'), ['password' => 'wrong-password'])
        ->assertStatus(429)
        ->assertHeader('Retry-After');

    expect($user->fresh())->not->toBeNull();
});

test('profile update limit is per user, so another user is not blocked', function () {
    $first = User::factory()->create();
    $second = User::factory()->create();

    for ($i = 0; $i < 10; $i++) {
        $this->actingAs($first)
            ->patch(route('profile.update'), [
                'name' => 'First',
                'email' => $first->email,
            ]);
    }

    $this->actingAs($second)
        ->patch(route('profile.update'), [
            'name' => 'Second',
            'email' => $second->email,
        ])
        ->assertRedirect(route('profile.edit'));
});

test('registration allows 5 requests per minute then returns 429', function () {
    for ($i = 0; $i < 5; $i++) {
        expect($this->post('/register', [])->status())->not->toBe(429);
    }

    $this->post('/register', [])
        ->assertStatus(429)
        ->assertHeader('Retry-After');
});

test('password email allows 3 requests per minute then returns 429', function () {
    for ($i = 0; $i < 3; $i++) {
        expect($this->post('/forgot-password', [])->status())->not->toBe(429);
    }

    $this->post('/forgot-password', [])
        ->assertStatus(429)
        ->assertHeader('Retry-After');
});

test('password update allows 5 requests per minute then returns 429', function () {
    for ($i = 0; $i < 5; $i++) {
        expect($this->post('/reset-password', [])->status())->not->toBe(429);
    }

    $this->post('/reset-password', [])
        ->assertStatus(429)
        ->assertHeader('Retry-After');
});

test('profile updates do not use up the password change limit', function () {
    $user = User::factory()->create();

    for ($i = 0; $i < 6; $i++) {
        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => 'Test User',
                'email' => $user->email,
            ])
            ->assertRedirect(route('profile.edit'));
    }

    $this->actingAs($user)
        ->put(route('user-password.update'), [
            'current_password' => 'password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])
        ->assertSessionHasNoErrors()
        ->assertStatus(302);
});

test('profile updates do not use up the account deletion limit', function () {
    $user = User::factory()->create();

    for ($i = 0; $i < 10; $i++) {
        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => 'Test User',
                'email' => $user->email,
            ]);
    }

    $this->actingAs($user)
        ->delete(route('profile.destroy'), ['password' => 'wrong-password'])
        ->assertStatus(302);
});

test('visiting /hello does not use up the profile update limit', function () {
    $user = User::factory()->create();

    for ($i = 0; $i < 10; $i++) {
        $this->actingAs($user)->get('/hello')->assertOk();
    }

    $this->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => 'Test User',
            'email' => $user->email,
        ])
        ->assertRedirect(route('profile.edit'));
});

test('password change allows 6 requests per minute then returns 429', function () {
    $user = User::factory()->create();

    for ($i = 0; $i < 6; $i++) {
        $this->actingAs($user)
            ->put(route('user-password.update'), [])
            ->assertStatus(302);
    }

    $this->actingAs($user)
        ->put(route('user-password.update'), [])
        ->assertStatus(429)
        ->assertHeader('Retry-After');
});
