<?php

use App\Models\User;

dataset('pages', [
    'home page' => ['/', 200],
    'login page' => ['/login', 200],
    'redirect to login' => ['/dashboard', 302],
    'missing page' => ['/does-not-exist', 404],
]);

test('responses include the security headers', function (string $url, int $status) {
    $this->get($url)
        ->assertStatus($status)
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('Content-Security-Policy', "frame-ancestors 'none'; base-uri 'self'; object-src 'none'; form-action 'self'")
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Permissions-Policy', 'camera=(), geolocation=(), microphone=()');
})->with('pages');

test('forbidden pages include the security headers', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('admin.users.index'))
        ->assertForbidden()
        ->assertHeader('X-Frame-Options', 'DENY');
});

test('browsers are told to require https only on the production https site', function (string $env, string $url, bool $expected) {
    $this->app['env'] = $env;

    $response = $this->get($url);

    $expected
        ? $response->assertHeader('Strict-Transport-Security', 'max-age=31536000')
        : $response->assertHeaderMissing('Strict-Transport-Security');
})->with([
    'production over https' => ['production', 'https://localhost/', true],
    'production over http' => ['production', 'http://localhost/', false],
    'local over https' => ['local', 'https://localhost/', false],
]);
