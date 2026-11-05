<?php

use App\Models\Category;
use App\Models\SubCategory;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
});

test('operators can not access categories', function () {
    $operator = User::factory()->create();

    $this->actingAs($operator)->get(route('categories.index'))->assertForbidden();
    $this->actingAs($operator)->post(route('categories.store'), ['code' => 'PK', 'name' => 'Perlengkapan Kantor'])->assertForbidden();

    expect(Category::count())->toBe(0);
});

test('categories are paginated by ten', function () {
    Category::factory()->count(11)->create();

    $this->actingAs($this->admin)
        ->get(route('categories.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('categories/index')
            ->has('categories.data', 10)
            ->where('categories.total', 11));
});

test('categories can be searched by code or name', function (string $search) {
    Category::factory()->create(['code' => 'PK', 'name' => 'Perlengkapan Kantor']);
    Category::factory()->create(['code' => 'FO', 'name' => 'Makanan']);

    $this->actingAs($this->admin)
        ->get(route('categories.index', ['search' => $search]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('categories.data', 1)
            ->where('categories.data.0.code', 'PK'));
})->with(['code' => 'pk', 'name' => 'lengkap']);

test('admins can create a category', function () {
    $this->actingAs($this->admin)
        ->post(route('categories.store'), ['code' => 'pk', 'name' => 'Perlengkapan Kantor'])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('categories', ['code' => 'PK', 'name' => 'Perlengkapan Kantor']);
});

test('category fields are required', function () {
    $this->actingAs($this->admin)
        ->post(route('categories.store'), [])
        ->assertSessionHasErrors(['code', 'name']);
});

test('category code must be unique and at most ten characters', function (string $code) {
    Category::factory()->create(['code' => 'PK']);

    $this->actingAs($this->admin)
        ->post(route('categories.store'), ['code' => $code, 'name' => 'Kategori'])
        ->assertSessionHasErrors('code');
})->with(['duplicate' => 'PK', 'too long' => 'ABCDEFGHIJK']);

test('category name must be at most one hundred characters', function () {
    $this->actingAs($this->admin)
        ->post(route('categories.store'), ['code' => 'PK', 'name' => str_repeat('a', 101)])
        ->assertSessionHasErrors('name');
});

test('admins can update a category keeping its own code', function () {
    $category = Category::factory()->create(['code' => 'PK', 'name' => 'Lama']);

    $this->actingAs($this->admin)
        ->put(route('categories.update', $category), ['code' => 'PK', 'name' => 'Perlengkapan Kantor'])
        ->assertSessionHasNoErrors();

    expect($category->fresh()->name)->toBe('Perlengkapan Kantor');
});

test('admins can delete a category without sub categories', function () {
    $category = Category::factory()->create();

    $this->actingAs($this->admin)->delete(route('categories.destroy', $category))->assertRedirect();

    $this->assertModelMissing($category);
});

test('a category with sub categories can not be deleted', function () {
    $category = Category::factory()->create();
    SubCategory::factory()->for($category)->create();

    $this->actingAs($this->admin)->delete(route('categories.destroy', $category))->assertRedirect();

    $this->assertModelExists($category);
});
