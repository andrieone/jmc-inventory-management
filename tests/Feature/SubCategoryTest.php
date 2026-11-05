<?php

use App\Models\Category;
use App\Models\SubCategory;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->category = Category::factory()->create(['name' => 'Perlengkapan Kantor']);
});

test('operators can not access sub categories', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('sub-categories.index'))
        ->assertForbidden();
});

test('sub categories are paginated by ten', function () {
    SubCategory::factory()->count(11)->for($this->category)->create();

    $this->actingAs($this->admin)
        ->get(route('sub-categories.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('sub-categories/index')
            ->has('subCategories.data', 10)
            ->where('subCategories.total', 11));
});

test('sub categories can be searched by category name or sub category name', function (string $search) {
    SubCategory::factory()->for($this->category)->create(['name' => 'Alat Tulis']);
    SubCategory::factory()->for(Category::factory()->create(['name' => 'Makanan']))->create(['name' => 'Snack']);

    $this->actingAs($this->admin)
        ->get(route('sub-categories.index', ['search' => $search]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('subCategories.data', 1)
            ->where('subCategories.data.0.name', 'Alat Tulis'));
})->with(['category name' => 'kantor', 'sub category name' => 'tulis']);

test('admins can create a sub category', function () {
    $this->actingAs($this->admin)
        ->post(route('sub-categories.store'), [
            'category_id' => $this->category->id,
            'name' => 'Alat Tulis',
            'price_limit' => 500000,
        ])
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('sub_categories', [
        'category_id' => $this->category->id,
        'name' => 'Alat Tulis',
        'price_limit' => 500000,
    ]);
});

test('sub category fields are required', function () {
    $this->actingAs($this->admin)
        ->post(route('sub-categories.store'), [])
        ->assertSessionHasErrors(['category_id', 'name', 'price_limit']);
});

test('sub category input is validated', function (array $input, string $field) {
    $this->actingAs($this->admin)
        ->post(route('sub-categories.store'), [
            'category_id' => $this->category->id,
            'name' => 'Alat Tulis',
            'price_limit' => 500000,
            ...$input,
        ])
        ->assertSessionHasErrors($field);
})->with([
    'unknown category' => [['category_id' => 999], 'category_id'],
    'name too long' => [['name' => str_repeat('a', 101)], 'name'],
    'price limit not numeric' => [['price_limit' => '500.000'], 'price_limit'],
    'price limit zero' => [['price_limit' => 0], 'price_limit'],
]);

test('admins can update a sub category', function () {
    $subCategory = SubCategory::factory()->for($this->category)->create();

    $this->actingAs($this->admin)
        ->put(route('sub-categories.update', $subCategory), [
            'category_id' => $this->category->id,
            'name' => 'Perabotan',
            'price_limit' => 7500000,
        ])
        ->assertSessionHasNoErrors();

    expect($subCategory->fresh())
        ->name->toBe('Perabotan')
        ->price_limit->toBe(7500000);
});

test('admins can delete a sub category', function () {
    $subCategory = SubCategory::factory()->for($this->category)->create();

    $this->actingAs($this->admin)->delete(route('sub-categories.destroy', $subCategory))->assertRedirect();

    $this->assertModelMissing($subCategory);
});
