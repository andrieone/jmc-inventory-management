<?php

use App\Models\Category;
use App\Models\IncomingGood;
use App\Models\IncomingGoodItem;
use App\Models\SubCategory;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->operator = User::factory()->create(['name' => 'Liana Operator']);
    $this->category = Category::factory()->create(['code' => 'ATK', 'name' => 'Perlengkapan Kantor']);
    $this->subCategory = SubCategory::factory()->for($this->category)->create(['name' => 'Alat Tulis', 'price_limit' => 500_000]);
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function incomingGoodInput(array $overrides = []): array
{
    return [
        'operator_id' => test()->operator->id,
        'category_id' => test()->category->id,
        'sub_category_id' => test()->subCategory->id,
        'origin' => 'PT. Sidomakmur',
        'letter_number' => 'SM/001/X/2026',
        'items' => [
            ['name' => 'Kertas HVS A4 60Gr', 'price' => 61000, 'quantity' => 4, 'unit' => 'Rim', 'expired_at' => null],
            ['name' => 'Bolpoint Pilot Std', 'price' => 20000, 'quantity' => 5, 'unit' => 'Dus', 'expired_at' => '2027-01-31'],
        ],
        ...$overrides,
    ];
}

test('admins see every record while operators only see their own', function () {
    IncomingGood::factory()->withItems()->for($this->operator, 'operator')->for($this->subCategory)->create();
    IncomingGood::factory()->withItems()->for(User::factory()->create(), 'operator')->for($this->subCategory)->create();

    $this->actingAs($this->admin)
        ->get(route('incoming-goods.index'))
        ->assertInertia(fn (Assert $page) => $page->component('incoming-goods/index')->has('incomingGoods.data', 2));

    $this->actingAs($this->operator)
        ->get(route('incoming-goods.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('incomingGoods.data', 1)
            ->where('incomingGoods.data.0.operator', 'Liana Operator'));
});

test('incoming goods are paginated by ten records', function () {
    IncomingGood::factory()->count(11)->withItems(2)->for($this->operator, 'operator')->for($this->subCategory)->create();

    $this->actingAs($this->admin)
        ->get(route('incoming-goods.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('incomingGoods.data', 10)
            ->has('incomingGoods.data.0.items', 2)
            ->where('incomingGoods.total', 11));
});

test('the create form only offers the operator themselves to operators', function () {
    User::factory()->create();

    $this->actingAs($this->operator)
        ->get(route('incoming-goods.create'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('incoming-goods/form')
            ->has('operators', 1)
            ->where('operators.0.id', $this->operator->id));
});

test('the create form offers admins every unlocked operator', function () {
    User::factory()->locked()->create();

    $this->actingAs($this->admin)
        ->get(route('incoming-goods.create'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('operators', 1)
            ->where('operators.0.id', $this->operator->id));
});

test('incoming goods are stored with their items and totals', function () {
    $this->actingAs($this->admin)
        ->post(route('incoming-goods.store'), incomingGoodInput())
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('incoming-goods.index'));

    $incomingGood = IncomingGood::sole();

    expect($incomingGood)
        ->operator_id->toBe($this->operator->id)
        ->origin->toBe('PT. Sidomakmur')
        ->is_verified->toBeFalse()
        ->and($incomingGood->items->map->only(['code', 'name', 'total'])->all())->toBe([
            ['code' => 'ATK0001', 'name' => 'Kertas HVS A4 60Gr', 'total' => 244000],
            ['code' => 'ATK0002', 'name' => 'Bolpoint Pilot Std', 'total' => 100000],
        ]);
});

test('an item name already recorded in the category keeps its code', function () {
    $this->actingAs($this->admin)->post(route('incoming-goods.store'), incomingGoodInput());

    $this->actingAs($this->admin)->post(route('incoming-goods.store'), incomingGoodInput([
        'items' => [
            ['name' => 'Map Plastik', 'price' => 5000, 'quantity' => 1, 'unit' => 'Pak'],
            ['name' => 'kertas hvs a4 60gr', 'price' => 60000, 'quantity' => 1, 'unit' => 'Rim'],
        ],
    ]));

    expect(IncomingGood::latest('id')->first()->items->pluck('code')->all())->toBe(['ATK0003', 'ATK0001']);
});

test('operators are always recorded as the receiving operator', function () {
    $otherOperator = User::factory()->create();

    $this->actingAs($this->operator)
        ->post(route('incoming-goods.store'), incomingGoodInput(['operator_id' => $otherOperator->id]))
        ->assertSessionHasNoErrors();

    expect(IncomingGood::sole()->operator_id)->toBe($this->operator->id);
});

test('admins must choose a user with the operator role', function () {
    $this->actingAs($this->admin)
        ->post(route('incoming-goods.store'), incomingGoodInput(['operator_id' => $this->admin->id]))
        ->assertSessionHasErrors('operator_id');
});

test('the sub category must belong to the chosen category', function () {
    $otherSubCategory = SubCategory::factory()->create();

    $this->actingAs($this->admin)
        ->post(route('incoming-goods.store'), incomingGoodInput(['sub_category_id' => $otherSubCategory->id]))
        ->assertSessionHasErrors('sub_category_id');
});

test('header fields and at least one item are required', function () {
    $this->actingAs($this->admin)
        ->post(route('incoming-goods.store'), [])
        ->assertSessionHasErrors(['operator_id', 'category_id', 'sub_category_id', 'origin', 'items']);
});

test('incoming goods input is validated', function (array $input, string $field) {
    $this->actingAs($this->admin)
        ->post(route('incoming-goods.store'), incomingGoodInput($input))
        ->assertSessionHasErrors($field);
})->with([
    'origin too long' => [['origin' => str_repeat('a', 201)], 'origin'],
    'letter number too long' => [['letter_number' => str_repeat('a', 101)], 'letter_number'],
    'item name missing' => [['items' => [['name' => '', 'price' => 1000, 'quantity' => 1, 'unit' => 'Buah']]], 'items.0.name'],
    'item name too long' => [['items' => [['name' => str_repeat('a', 201), 'price' => 1000, 'quantity' => 1, 'unit' => 'Buah']]], 'items.0.name'],
    'item price missing' => [['items' => [['name' => 'Pena', 'price' => '', 'quantity' => 1, 'unit' => 'Buah']]], 'items.0.price'],
    'item quantity not numeric' => [['items' => [['name' => 'Pena', 'price' => 1000, 'quantity' => 'dua', 'unit' => 'Buah']]], 'items.0.quantity'],
    'item unit missing' => [['items' => [['name' => 'Pena', 'price' => 1000, 'quantity' => 1, 'unit' => '']]], 'items.0.unit'],
    'item unit too long' => [['items' => [['name' => 'Pena', 'price' => 1000, 'quantity' => 1, 'unit' => str_repeat('a', 41)]]], 'items.0.unit'],
    'item expiry not a date' => [['items' => [['name' => 'Pena', 'price' => 1000, 'quantity' => 1, 'unit' => 'Buah', 'expired_at' => 'besok']]], 'items.0.expired_at'],
]);

test('the grand total may not exceed the sub category price limit', function () {
    $this->actingAs($this->admin)
        ->post(route('incoming-goods.store'), incomingGoodInput([
            'items' => [
                ['name' => 'Kertas', 'price' => 250000, 'quantity' => 2, 'unit' => 'Rim'],
                ['name' => 'Pena', 'price' => 1, 'quantity' => 1, 'unit' => 'Buah'],
            ],
        ]))
        ->assertSessionHasErrors(['items' => 'Total harga seluruh barang (Rp 500.001) melebihi batas harga sub kategori (Rp 500.000).']);

    expect(IncomingGood::count())->toBe(0);
});

test('the grand total may equal the sub category price limit', function () {
    $this->actingAs($this->admin)
        ->post(route('incoming-goods.store'), incomingGoodInput([
            'items' => [['name' => 'Kertas', 'price' => 250000, 'quantity' => 2, 'unit' => 'Rim']],
        ]))
        ->assertSessionHasNoErrors();

    expect(IncomingGood::count())->toBe(1);
});

test('a doc, docx or zip attachment is stored', function () {
    Storage::fake('local');

    $this->actingAs($this->admin)
        ->post(route('incoming-goods.store'), incomingGoodInput([
            'attachment' => UploadedFile::fake()->create('surat-jalan.docx', 120, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
        ]))
        ->assertSessionHasNoErrors();

    $incomingGood = IncomingGood::sole();

    expect($incomingGood->attachment_name)->toBe('surat-jalan.docx');
    Storage::disk('local')->assertExists($incomingGood->attachment_path);
});

test('attachments of other types are rejected', function () {
    Storage::fake('local');

    $this->actingAs($this->admin)
        ->post(route('incoming-goods.store'), incomingGoodInput([
            'attachment' => UploadedFile::fake()->create('surat-jalan.pdf', 120, 'application/pdf'),
        ]))
        ->assertSessionHasErrors('attachment');
});

test('updating replaces the items and keeps the attachment when none is uploaded', function () {
    $incomingGood = IncomingGood::factory()->withItems(3)->for($this->operator, 'operator')->for($this->subCategory)
        ->create(['attachment_path' => 'attachments/lama.zip', 'attachment_name' => 'lama.zip']);

    $this->actingAs($this->operator)
        ->put(route('incoming-goods.update', $incomingGood), incomingGoodInput(['origin' => 'PT. Sejahtera']))
        ->assertSessionHasNoErrors();

    $incomingGood->refresh();

    expect($incomingGood)
        ->origin->toBe('PT. Sejahtera')
        ->attachment_name->toBe('lama.zip')
        ->and($incomingGood->items)->toHaveCount(2)
        ->and(IncomingGoodItem::count())->toBe(2);
});

test('operators can not view, update or delete records of other operators', function () {
    $incomingGood = IncomingGood::factory()->withItems()->for(User::factory()->create(), 'operator')->for($this->subCategory)->create();

    $this->actingAs($this->operator)->get(route('incoming-goods.edit', $incomingGood))->assertForbidden();
    $this->actingAs($this->operator)->put(route('incoming-goods.update', $incomingGood), incomingGoodInput())->assertForbidden();
    $this->actingAs($this->operator)->delete(route('incoming-goods.destroy', $incomingGood))->assertForbidden();
    $this->actingAs($this->operator)->get(route('incoming-goods.attachment', $incomingGood))->assertForbidden();

    $this->assertModelExists($incomingGood);
});

test('deleting removes the items and the attachment', function () {
    Storage::fake('local');
    Storage::disk('local')->put('attachments/surat.zip', 'zip');

    $incomingGood = IncomingGood::factory()->withItems(2)->for($this->operator, 'operator')->for($this->subCategory)
        ->create(['attachment_path' => 'attachments/surat.zip', 'attachment_name' => 'surat.zip']);

    $this->actingAs($this->operator)->delete(route('incoming-goods.destroy', $incomingGood))->assertRedirect();

    $this->assertModelMissing($incomingGood);
    expect(IncomingGoodItem::count())->toBe(0);
    Storage::disk('local')->assertMissing('attachments/surat.zip');
});

test('the attachment can be downloaded by the owner', function () {
    Storage::fake('local');
    Storage::disk('local')->put('attachments/abc.zip', 'zip');

    $incomingGood = IncomingGood::factory()->for($this->operator, 'operator')->for($this->subCategory)
        ->create(['attachment_path' => 'attachments/abc.zip', 'attachment_name' => 'surat.zip']);

    $this->actingAs($this->operator)
        ->get(route('incoming-goods.attachment', $incomingGood))
        ->assertOk()
        ->assertDownload('surat.zip');
});

test('sub categories and users referenced by incoming goods can not be deleted', function () {
    IncomingGood::factory()->for($this->operator, 'operator')->for($this->subCategory)->create();

    $this->actingAs($this->admin)->delete(route('sub-categories.destroy', $this->subCategory));
    $this->actingAs($this->admin)->delete(route('users.destroy', $this->operator));

    $this->assertModelExists($this->subCategory);
    $this->assertModelExists($this->operator);
});

test('incoming goods can be filtered by category, sub category and year', function (string $filter) {
    $otherSubCategory = SubCategory::factory()->create();
    $expected = IncomingGood::factory()->withItems()->for($this->operator, 'operator')->for($this->subCategory)
        ->create(['origin' => 'PT. Cocok', 'created_at' => '2025-03-01 10:00:00']);
    IncomingGood::factory()->withItems()->for($this->operator, 'operator')->for($otherSubCategory)
        ->create(['created_at' => '2024-03-01 10:00:00']);

    $query = match ($filter) {
        'category' => ['category_id' => $this->category->id],
        'sub category' => ['sub_category_id' => $this->subCategory->id],
        'year' => ['year' => 2025],
    };

    $this->actingAs($this->admin)
        ->get(route('incoming-goods.index', $query))
        ->assertInertia(fn (Assert $page) => $page
            ->has('incomingGoods.data', 1)
            ->where('incomingGoods.data.0.id', $expected->id)
            ->where('years', [2025, 2024]));
})->with(['category', 'sub category', 'year']);

test('incoming goods can be searched by origin or sub category name', function (string $search) {
    IncomingGood::factory()->for($this->operator, 'operator')->for($this->subCategory)->create(['origin' => 'PT. Sidomakmur']);
    IncomingGood::factory()->for($this->operator, 'operator')
        ->for(SubCategory::factory()->create(['name' => 'Perabotan']))
        ->create(['origin' => 'PT. Sejahtera']);

    $this->actingAs($this->admin)
        ->get(route('incoming-goods.index', ['search' => $search]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('incomingGoods.data', 1)
            ->where('incomingGoods.data.0.origin', 'PT. Sidomakmur'));
})->with(['origin' => 'sidomak', 'sub category name' => 'alat tulis']);

test('incoming goods can be sorted by date, origin and total', function (string $sort, string $direction, array $expectedOrigins) {
    $cheap = IncomingGood::factory()->for($this->operator, 'operator')->for($this->subCategory)
        ->create(['origin' => 'B Murah', 'created_at' => '2026-01-01 08:00:00']);
    $cheap->items()->create(['code' => 'ATK0001', 'name' => 'Pena', 'price' => 1000, 'quantity' => 1, 'unit' => 'Buah', 'total' => 1000]);

    $expensive = IncomingGood::factory()->for($this->operator, 'operator')->for($this->subCategory)
        ->create(['origin' => 'C Mahal', 'created_at' => '2026-02-01 08:00:00']);
    $expensive->items()->create(['code' => 'ATK0002', 'name' => 'Kertas', 'price' => 50000, 'quantity' => 2, 'unit' => 'Rim', 'total' => 100000]);

    $middle = IncomingGood::factory()->for($this->operator, 'operator')->for($this->subCategory)
        ->create(['origin' => 'A Sedang', 'created_at' => '2026-03-01 08:00:00']);
    $middle->items()->create(['code' => 'ATK0003', 'name' => 'Map', 'price' => 5000, 'quantity' => 2, 'unit' => 'Pak', 'total' => 10000]);

    $this->actingAs($this->admin)
        ->get(route('incoming-goods.index', ['sort' => $sort, 'direction' => $direction]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('incomingGoods.data', fn ($rows) => collect($rows)->pluck('origin')->all() === $expectedOrigins));
})->with([
    'newest first by default' => ['date', 'desc', ['A Sedang', 'C Mahal', 'B Murah']],
    'origin ascending' => ['origin', 'asc', ['A Sedang', 'B Murah', 'C Mahal']],
    'total descending' => ['total', 'desc', ['C Mahal', 'A Sedang', 'B Murah']],
    'total ascending' => ['total', 'asc', ['B Murah', 'A Sedang', 'C Mahal']],
]);

test('admins can toggle the verification status', function () {
    $incomingGood = IncomingGood::factory()->for($this->operator, 'operator')->for($this->subCategory)->create();

    $this->actingAs($this->admin)->patch(route('incoming-goods.toggle-verification', $incomingGood))->assertRedirect();
    expect($incomingGood->fresh()->is_verified)->toBeTrue();

    $this->actingAs($this->admin)->patch(route('incoming-goods.toggle-verification', $incomingGood));
    expect($incomingGood->fresh()->is_verified)->toBeFalse();
});

test('operators can not verify incoming goods, even their own', function () {
    $incomingGood = IncomingGood::factory()->for($this->operator, 'operator')->for($this->subCategory)->create();

    $this->actingAs($this->operator)
        ->patch(route('incoming-goods.toggle-verification', $incomingGood))
        ->assertForbidden();

    expect($incomingGood->fresh()->is_verified)->toBeFalse();
});
