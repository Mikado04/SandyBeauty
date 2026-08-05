<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ProductFactory extends Factory
{
    public function definition(): array
    {
        $suffix = fake()->unique()->numberBetween(1, 999999);
        $name   = ucfirst(fake()->words(3, true));
        $min    = fake()->numberBetween(10, 100) * 500;

        return [
            'category_id'    => Category::factory(),
            'code'           => 'SB-' . $suffix,
            'slug'           => Str::slug($name) . '-' . $suffix,
            'name'           => $name,
            'format'         => fake()->randomElement(['30 ml', '100 ml', '250 ml']),
            'pao_months'     => fake()->randomElement([6, 12, 24]),
            'price_min'      => $min,
            'price_max'      => $min + 5000,
            'price_currency' => 'FCFA',
            'positioning'    => fake()->sentence(),
            'description'    => fake()->paragraph(),
            'in_stock'       => true,
            'sort_order'     => fake()->numberBetween(0, 50),
        ];
    }
}
