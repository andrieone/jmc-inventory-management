<?php

namespace Database\Factories;

use App\Models\IncomingGood;
use App\Models\IncomingGoodItem;
use App\Models\SubCategory;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<IncomingGood>
 */
class IncomingGoodFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'operator_id' => User::factory(),
            'sub_category_id' => SubCategory::factory(),
            'origin' => 'PT. '.fake()->company(),
            'letter_number' => fake()->optional()->bothify('SM/###/??/2026'),
            'is_verified' => false,
        ];
    }

    /**
     * Indicate that the incoming goods have been verified.
     */
    public function verified(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_verified' => true,
        ]);
    }

    /**
     * Add the given number of item rows.
     */
    public function withItems(int $count = 1): static
    {
        return $this->has(IncomingGoodItem::factory()->count($count), 'items');
    }
}
