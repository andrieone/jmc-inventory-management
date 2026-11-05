<?php

namespace Database\Seeders;

use App\Actions\SaveIncomingGood;
use App\Models\IncomingGood;
use App\Models\SubCategory;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class IncomingGoodSeeder extends Seeder
{
    /**
     * Seed sample incoming goods spread over the last two years.
     */
    public function run(SaveIncomingGood $saveIncomingGood): void
    {
        if (IncomingGood::query()->exists()) {
            return;
        }

        $operators = User::query()->operators()->orderBy('id')->get();
        $subCategories = SubCategory::query()->get()->keyBy('name');

        $records = [
            ['Alat Tulis', 'PT. Sidomakmur', '2026-10-04 10:00:00', true, [
                $this->item('Kertas HVS A4 60Gr', 61_000, 4, 'Rim'),
                $this->item('Bolpoint Pilot Std', 20_000, 5, 'Dus'),
            ]],
            ['Alat Tulis', 'PT. Sejahtera', '2026-10-01 11:00:00', true, [
                $this->item('Kertas HVS A4 60Gr', 60_000, 1, 'Rim'),
                $this->item('Bolpoint Pilot Std', 20_000, 1, 'Dus'),
            ]],
            ['Perabotan', 'CV. Mebel Jaya', '2026-09-18 09:30:00', false, [
                $this->item('Kursi Kerja Ergonomis', 1_250_000, 4, 'Buah'),
                $this->item('Meja Kerja 120cm', 950_000, 2, 'Buah'),
            ]],
            ['Komputer & Laptop', 'PT. Datacomp Indonesia', '2026-08-22 14:15:00', true, [
                $this->item('Laptop Core i5 14 inch', 11_500_000, 2, 'Unit'),
                $this->item('Monitor 24 inch', 2_100_000, 3, 'Unit'),
            ]],
            ['Aksesoris Komputer', 'Toko Komputer Sinar', '2026-08-05 13:00:00', false, [
                $this->item('Mouse Wireless', 125_000, 10, 'Buah'),
                $this->item('Keyboard USB', 150_000, 5, 'Buah'),
                $this->item('Flashdisk 64GB', 95_000, 6, 'Buah'),
            ]],
            ['Snack', 'PT. Indofood Distribusi', '2026-07-14 08:45:00', true, [
                $this->item('Biskuit Kaleng', 85_000, 4, 'Kaleng', '2027-07-14'),
                $this->item('Kacang Kulit 250gr', 22_000, 10, 'Bungkus', '2027-01-14'),
            ]],
            ['Minuman', 'CV. Tirta Segar', '2026-06-03 10:20:00', false, [
                $this->item('Air Mineral 600ml', 48_000, 10, 'Dus', '2027-06-03'),
                $this->item('Teh Celup', 15_000, 12, 'Kotak', '2027-12-31'),
            ]],
            ['Alat Kebersihan', 'Toko Bersih Selalu', '2026-05-12 15:10:00', true, [
                $this->item('Sapu Ijuk', 35_000, 6, 'Buah'),
                $this->item('Cairan Pel Lantai 1L', 28_000, 12, 'Botol'),
            ]],
            ['Kertas & Map', 'PT. Sidomakmur', '2026-04-08 09:00:00', false, [
                $this->item('Map Plastik Kancing', 3_500, 50, 'Buah'),
                $this->item('Kertas HVS F4 70Gr', 65_000, 5, 'Rim'),
            ]],
            ['Alat Tulis', 'PT. Sejahtera', '2026-03-17 11:40:00', true, [
                $this->item('Spidol Whiteboard', 9_000, 24, 'Buah'),
                $this->item('Stabilo Boss', 11_000, 12, 'Buah'),
            ]],
            ['Snack', 'Toko Kue Bu Ani', '2026-02-20 16:00:00', false, [
                $this->item('Roti Manis', 7_500, 40, 'Buah', '2026-02-25'),
            ]],
            ['Alat Tulis', 'CV. Abadi Stationery', '2025-12-09 10:00:00', true, [
                $this->item('Bolpoint Pilot Std', 19_500, 6, 'Dus'),
                $this->item('Penghapus Pensil', 3_000, 20, 'Buah'),
            ]],
            ['Perabotan', 'CV. Mebel Jaya', '2025-11-03 13:30:00', true, [
                $this->item('Lemari Arsip Besi', 2_750_000, 2, 'Unit'),
            ]],
            ['Aksesoris Komputer', 'Toko Komputer Sinar', '2025-09-25 09:15:00', true, [
                $this->item('Kabel HDMI 2m', 65_000, 8, 'Buah'),
                $this->item('Mouse Wireless', 120_000, 4, 'Buah'),
            ]],
            ['Minuman', 'CV. Tirta Segar', '2025-07-01 08:00:00', true, [
                $this->item('Air Mineral 600ml', 46_000, 12, 'Dus', '2026-07-01'),
            ]],
        ];

        foreach ($records as $index => [$subCategoryName, $origin, $date, $isVerified, $items]) {
            $incomingGood = $saveIncomingGood->handle(new IncomingGood, [
                'operator_id' => $operators[$index % $operators->count()]->id,
                'sub_category_id' => $subCategories[$subCategoryName]->id,
                'origin' => $origin,
                'letter_number' => sprintf('SM/%03d/%s', $index + 1, Carbon::parse($date)->format('m/Y')),
                'items' => $items,
            ]);

            $incomingGood->forceFill([
                'is_verified' => $isVerified,
                'created_at' => $date,
                'updated_at' => $date,
            ])->save();
        }
    }

    /**
     * Build one item row for the save action.
     *
     * @return array{name: string, price: int, quantity: int, unit: string, expired_at: string|null}
     */
    private function item(string $name, int $price, int $quantity, string $unit, ?string $expiredAt = null): array
    {
        return [
            'name' => $name,
            'price' => $price,
            'quantity' => $quantity,
            'unit' => $unit,
            'expired_at' => $expiredAt,
        ];
    }
}
