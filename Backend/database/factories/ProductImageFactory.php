<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProductImageFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_id'         => Product::factory(),
            'product_variant_id' => null,
            'path'               => 'produits/' . fake()->uuid() . '.webp',
            'alt'                => fake()->sentence(3),
            'is_primary'         => false,
            'sort_order'         => 0,
        ];
    }

    public function primary(): static
    {
        return $this->state(fn () => ['is_primary' => true]);
    }
}
