<?php

use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;

test('login screen can be rendered', function () {
    $response = $this->get(route('login'));

    $response->assertOk();
});

test('guests are redirected to the login page', function () {
    $this->get(route('home'))->assertRedirect(route('incoming-goods.index'));

    $this->get(route('incoming-goods.index'))->assertRedirect(route('login'));
});

test('users can authenticate with their username', function () {
    $user = User::factory()->create(['username' => 'operator01']);

    $response = $this->post(route('login.store'), [
        'username' => 'operator01',
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect(route('incoming-goods.index', absolute: false));
});

test('username and password are required', function () {
    $this->post(route('login.store'), [])
        ->assertSessionHasErrors(['username', 'password']);

    $this->assertGuest();
});

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create();

    $this->post(route('login.store'), [
        'username' => $user->username,
        'password' => 'wrong-password',
    ])->assertSessionHasErrors('username');

    $this->assertGuest();
});

test('locked users can not authenticate', function () {
    $user = User::factory()->locked()->create();

    $this->post(route('login.store'), [
        'username' => $user->username,
        'password' => 'password',
    ])->assertSessionHasErrors('username');

    $this->assertGuest();
});

test('users locked during a session are logged out on their next request', function () {
    $user = User::factory()->create();

    $this->actingAs($user);
    $user->update(['is_locked' => true]);

    $this->get(route('incoming-goods.index'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('username');

    $this->assertGuest();
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('logout'));

    $response->assertRedirect(route('home'));

    $this->assertGuest();
});

test('users are rate limited', function () {
    $user = User::factory()->create();

    RateLimiter::increment(md5('login'.implode('|', [$user->username, '127.0.0.1'])), amount: 5);

    $response = $this->post(route('login.store'), [
        'username' => $user->username,
        'password' => 'wrong-password',
    ]);

    $response->assertTooManyRequests();
});

test('registration is not available', function () {
    $this->get('/register')->assertNotFound();
});
