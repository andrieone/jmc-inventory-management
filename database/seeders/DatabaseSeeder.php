<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database with test accounts and demo data.
     */
    public function run(): void
    {
        User::query()->updateOrCreate(['username' => 'administrator'], [
            'role' => Role::Admin,
            'name' => 'Administrator',
            'email' => 'admin@jmc.co.id',
            'password' => 'Admin12345',
        ]);

        User::query()->updateOrCreate(['username' => 'operator01'], [
            'role' => Role::Operator,
            'name' => 'Joko Suyanto',
            'email' => 'joko.suyanto@jmc.co.id',
            'password' => 'Operator123',
        ]);

        User::query()->updateOrCreate(['username' => 'operator02'], [
            'role' => Role::Operator,
            'name' => 'Liana Dewi Lestari',
            'email' => 'liana.dewi@jmc.co.id',
            'password' => 'Operator123',
        ]);

        $this->call([
            MasterDataSeeder::class,
            IncomingGoodSeeder::class,
        ]);
    }
}
