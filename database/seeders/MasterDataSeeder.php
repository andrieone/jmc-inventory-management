<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\SubCategory;
use Illuminate\Database\Seeder;

class MasterDataSeeder extends Seeder
{
    /**
     * Seed the categories and sub categories with their price limits.
     */
    public function run(): void
    {
        $masterData = [
            ['code' => 'ATK', 'name' => 'Perlengkapan Kantor', 'subCategories' => [
                ['name' => 'Alat Tulis', 'price_limit' => 500_000],
                ['name' => 'Perabotan', 'price_limit' => 7_500_000],
                ['name' => 'Kertas & Map', 'price_limit' => 1_000_000],
            ]],
            ['code' => 'ELK', 'name' => 'Elektronik', 'subCategories' => [
                ['name' => 'Komputer & Laptop', 'price_limit' => 50_000_000],
                ['name' => 'Aksesoris Komputer', 'price_limit' => 5_000_000],
            ]],
            ['code' => 'FO', 'name' => 'Makanan', 'subCategories' => [
                ['name' => 'Snack', 'price_limit' => 1_000_000],
                ['name' => 'Minuman', 'price_limit' => 1_500_000],
            ]],
            ['code' => 'KBR', 'name' => 'Kebersihan', 'subCategories' => [
                ['name' => 'Alat Kebersihan', 'price_limit' => 2_000_000],
            ]],
        ];

        foreach ($masterData as $categoryData) {
            $category = Category::query()->updateOrCreate(
                ['code' => $categoryData['code']],
                ['name' => $categoryData['name']],
            );

            foreach ($categoryData['subCategories'] as $subCategoryData) {
                SubCategory::query()->updateOrCreate(
                    ['category_id' => $category->id, 'name' => $subCategoryData['name']],
                    ['price_limit' => $subCategoryData['price_limit']],
                );
            }
        }
    }
}
