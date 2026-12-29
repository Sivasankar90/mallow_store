<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => ucwords($this->faker->unique()->words(2, true)),
            'code' => 'PRD-' . strtoupper($this->faker->unique()->bothify('???-###')),
            'price' => $this->faker->randomFloat(2, 10, 1500),
            'tax_percentage' => $this->faker->randomElement([0, 5, 12, 18]),
            'stock_quantity' => $this->faker->numberBetween(15, 200),
        ];
    }

    public function lowStock(int $quantity = 3): static
    {
        return $this->state(fn () => [
            'stock_quantity' => $quantity,
        ]);
    }
}
