<?php

namespace Database\Factories;

use App\Models\IncomingGood;
use App\Models\IncomingGoodItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<IncomingGoodItem>
 */
class IncomingGoodItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $price = fake()->numberBetween(1, 50) * 1_000;
        $quantity = fake()->numberBetween(1, 5);

        return [
            'incoming_good_id' => IncomingGood::factory(),
            'code' => fake()->unique()->bothify('BRG####'),
            'name' => fake()->words(3, true),
            'price' => $price,
            'quantity' => $quantity,
            'unit' => fake()->randomElement(['Buah', 'Rim', 'Dus', 'Pak']),
            'total' => $price * $quantity,
            'expired_at' => null,
        ];
    }
}
