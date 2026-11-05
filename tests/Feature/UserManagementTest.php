<?php

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create(['username' => 'administrator', 'name' => 'Administrator']);
});

/**
 * @param  array<string, string>  $overrides
 * @return array<string, string>
 */
function validUserInput(array $overrides = []): array
{
    return [
        'role' => 'operator',
        'username' => 'jokosuyanto',
        'password' => 'Rahasia123',
        'name' => 'Joko Suyanto',
        'email' => 'jokos@gmail.com',
        ...$overrides,
    ];
}

test('operators can not manage users', function () {
    $operator = User::factory()->create();

    $this->actingAs($operator)->get(route('users.index'))->assertForbidden();
    $this->actingAs($operator)->post(route('users.store'), validUserInput())->assertForbidden();

    $this->assertDatabaseMissing('users', ['username' => 'jokosuyanto']);
});

test('users are paginated by ten', function () {
    User::factory()->count(10)->create();

    $this->actingAs($this->admin)
        ->get(route('users.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('users/index')
            ->has('users.data', 10)
            ->where('users.total', 11));
});

test('users can be filtered by role', function () {
    User::factory()->count(2)->create();

    $this->actingAs($this->admin)
        ->get(route('users.index', ['role' => 'admin']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('users.data', 1)
            ->where('users.data.0.username', 'administrator'));
});

test('users can be searched by username or name', function (string $search) {
    User::factory()->create(['username' => 'jokosuyanto', 'name' => 'Joko Suyanto']);

    $this->actingAs($this->admin)
        ->get(route('users.index', ['search' => $search]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('users.data', 1)
            ->where('users.data.0.username', 'jokosuyanto'));
})->with(['username' => 'jokosu', 'name' => 'Suyanto']);

test('admins can create a user', function () {
    $this->actingAs($this->admin)
        ->post(route('users.store'), validUserInput(['username' => 'JokoSuyanto']))
        ->assertSessionHasNoErrors();

    $user = User::firstWhere('username', 'jokosuyanto');

    expect($user)->not->toBeNull()
        ->role->toBe(Role::Operator)
        ->is_locked->toBeFalse()
        ->and(Hash::check('Rahasia123', $user->password))->toBeTrue();
});

test('user fields are required when creating', function () {
    $this->actingAs($this->admin)
        ->post(route('users.store'), [])
        ->assertSessionHasErrors(['role', 'username', 'password', 'name', 'email']);
});

test('user input is validated', function (array $input, string $field) {
    $this->actingAs($this->admin)
        ->post(route('users.store'), validUserInput($input))
        ->assertSessionHasErrors($field);
})->with([
    'unknown role' => [['role' => 'superadmin'], 'role'],
    'username too short' => [['username' => 'joko'], 'username'],
    'username taken' => [['username' => 'administrator'], 'username'],
    'password too short' => [['password' => 'Ab1'], 'password'],
    'password without uppercase' => [['password' => 'rahasia123'], 'password'],
    'password without lowercase' => [['password' => 'RAHASIA123'], 'password'],
    'password without number' => [['password' => 'RahasiaSekali'], 'password'],
    'name too short' => [['name' => 'Joko'], 'name'],
    'email invalid' => [['email' => 'bukan-email'], 'email'],
    'email too short' => [['email' => 'a@b.co'], 'email'],
]);

test('updating a user without a password keeps the current password', function () {
    $user = User::factory()->create(['username' => 'jokosuyanto']);
    $originalPassword = $user->password;

    $this->actingAs($this->admin)
        ->put(route('users.update', $user), validUserInput(['password' => '', 'name' => 'Joko Suyanto Baru']))
        ->assertSessionHasNoErrors();

    expect($user->fresh())
        ->name->toBe('Joko Suyanto Baru')
        ->password->toBe($originalPassword);
});

test('updating a user with a password changes it', function () {
    $user = User::factory()->create(['username' => 'jokosuyanto']);

    $this->actingAs($this->admin)
        ->put(route('users.update', $user), validUserInput(['password' => 'PasswordBaru1']))
        ->assertSessionHasNoErrors();

    expect(Hash::check('PasswordBaru1', $user->fresh()->password))->toBeTrue();
});

test('admins can lock and unlock a user', function () {
    $user = User::factory()->create();

    $this->actingAs($this->admin)->patch(route('users.toggle-lock', $user));
    expect($user->fresh()->is_locked)->toBeTrue();

    $this->actingAs($this->admin)->patch(route('users.toggle-lock', $user));
    expect($user->fresh()->is_locked)->toBeFalse();
});

test('admins can not lock or delete their own account', function () {
    $this->actingAs($this->admin)->patch(route('users.toggle-lock', $this->admin));
    $this->actingAs($this->admin)->delete(route('users.destroy', $this->admin));

    expect($this->admin->fresh())
        ->not->toBeNull()
        ->is_locked->toBeFalse();
});

test('admins can delete a user', function () {
    $user = User::factory()->create();

    $this->actingAs($this->admin)->delete(route('users.destroy', $user))->assertRedirect();

    $this->assertModelMissing($user);
});
