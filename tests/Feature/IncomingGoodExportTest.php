<?php

use App\Actions\ExportIncomingGoods;
use App\Models\Category;
use App\Models\IncomingGood;
use App\Models\SubCategory;
use App\Models\User;
use OpenSpout\Reader\XLSX\Options;
use OpenSpout\Reader\XLSX\Reader;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->operator = User::factory()->create(['name' => 'Liana Operator']);
    $this->subCategory = SubCategory::factory()
        ->for(Category::factory()->create(['code' => 'ATK']))
        ->create(['name' => 'Alat Tulis']);
});

/**
 * Read the rows and merged ranges of the first sheet of an XLSX file.
 *
 * @return array{rows: list<list<mixed>>, merges: list<string>}
 */
function readSpreadsheet(string $path): array
{
    $reader = new Reader(new Options(SHOULD_LOAD_MERGE_CELLS: true));
    $reader->open($path);

    $rows = [];
    $merges = [];

    foreach ($reader->getSheetIterator() as $sheet) {
        foreach ($sheet->getRowIterator() as $row) {
            $rows[] = $row->toArray();
        }

        $merges = $sheet->getMergeCells();

        break;
    }

    $reader->close();

    return ['rows' => $rows, 'merges' => $merges];
}

test('the export follows the table view and merges record cells across item rows', function () {
    $incomingGood = IncomingGood::factory()->for($this->operator, 'operator')->for($this->subCategory)
        ->create(['origin' => 'PT. Sidomakmur', 'is_verified' => true, 'created_at' => '2026-10-04 10:00:00']);
    $incomingGood->items()->createMany([
        ['code' => 'ATK0001', 'name' => 'Kertas HVS A4 60Gr', 'price' => 61000, 'quantity' => 4, 'unit' => 'Rim', 'total' => 244000],
        ['code' => 'ATK0002', 'name' => 'Bolpoint Pilot Std', 'price' => 20000, 'quantity' => 5, 'unit' => 'Dus', 'total' => 100000],
    ]);

    $response = $this->actingAs($this->admin)->get(route('incoming-goods.export'));

    $response->assertOk()->assertDownload();

    $spreadsheet = readSpreadsheet($response->getFile()->getPathname());

    expect($spreadsheet['rows'])->toBe([
        ExportIncomingGoods::HEADINGS,
        [1, '04/10/2026 10:00:00', 'PT. Sidomakmur', 'Liana Operator', 'Alat Tulis', 'ATK0001', 'Kertas HVS A4 60Gr', 61000, '4 Rim', 244000, 'Terverifikasi'],
        ['', '', '', '', '', 'ATK0002', 'Bolpoint Pilot Std', 20000, '5 Dus', 100000, ''],
    ])->and($spreadsheet['merges'])->toEqualCanonicalizing(['A2:A3', 'B2:B3', 'C2:C3', 'D2:D3', 'E2:E3', 'K2:K3']);
});

test('the export applies the filters, search keyword and record visibility', function () {
    IncomingGood::factory()->withItems()->for($this->operator, 'operator')->for($this->subCategory)->create(['origin' => 'PT. Sidomakmur']);
    IncomingGood::factory()->withItems()->for($this->operator, 'operator')->for($this->subCategory)->create(['origin' => 'PT. Sejahtera']);
    IncomingGood::factory()->withItems()->for(User::factory()->create(), 'operator')->for($this->subCategory)->create(['origin' => 'PT. Sidomakmur Lain']);

    $response = $this->actingAs($this->operator)->get(route('incoming-goods.export', ['search' => 'sidomakmur']));

    $origins = collect(readSpreadsheet($response->getFile()->getPathname())['rows'])->skip(1)->pluck(2)->all();

    expect($origins)->toBe(['PT. Sidomakmur']);
});

test('the incoming goods letter can be printed by the owner', function () {
    $incomingGood = IncomingGood::factory()->for($this->operator, 'operator')->for($this->subCategory)
        ->create(['origin' => 'PT. Sidomakmur', 'letter_number' => 'SM/001/X/2026']);
    $incomingGood->items()->create(['code' => 'ATK0001', 'name' => 'Kertas HVS A4 60Gr', 'price' => 61000, 'quantity' => 4, 'unit' => 'Rim', 'total' => 244000]);

    $this->actingAs($this->operator)
        ->get(route('incoming-goods.print', $incomingGood))
        ->assertOk()
        ->assertSeeInOrder(['SURAT BARANG MASUK', 'SM/001/X/2026', 'PT. Sidomakmur', 'Liana Operator', 'Kertas HVS A4 60Gr', '244.000']);
});

test('operators can not print letters of other operators', function () {
    $incomingGood = IncomingGood::factory()->for(User::factory()->create(), 'operator')->for($this->subCategory)->create();

    $this->actingAs($this->operator)
        ->get(route('incoming-goods.print', $incomingGood))
        ->assertForbidden();
});
