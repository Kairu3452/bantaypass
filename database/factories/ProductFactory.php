<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->randomElement(['Guest Day Pass', 'Visitor Parking', 'Pool Guest Pass']).' '.fake()->unique()->numberBetween(1, 9999),
            'price' => fake()->randomFloat(2, 20, 500),
            'stock_quantity' => 10,
            'validity_hours' => 12,
        ];
    }
}
