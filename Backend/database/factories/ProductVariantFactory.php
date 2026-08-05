<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProductVariantFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_id'   => Product::factory(),
            'variant_code' => 'V-' . fake()->unique()->numberBetween(1, 999999),
            'variant_name' => ucfirst(fake()->words(2, true)),
            'formulation'  => fake()->words(3, true),
            'specs'        => [
                'type_peau'    => fake()->randomElement(['Sèche', 'Mixte', 'Sensible']),
                'benefice_cle' => fake()->words(3, true),
            ],
            'price_min'    => 10000,
            'price_max'    => 12000,
            'in_stock'     => true,
            'sort_order'   => fake()->numberBetween(0, 10),
        ];
    }
}
