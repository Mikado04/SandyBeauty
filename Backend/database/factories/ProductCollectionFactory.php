<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ProductCollectionFactory extends Factory
{
    public function definition(): array
    {
        $suffix = fake()->unique()->numberBetween(1, 999999);
        $name   = ucfirst(fake()->words(2, true));

        return [
            'name'              => $name,
            'slug'              => Str::slug($name) . '-' . $suffix,
            'positioning'       => fake()->sentence(),
            'packaging'         => fake()->words(3, true),
            'price_positioning' => fake()->randomElement(['Premium', 'Accessible', null]),
            'sort_order'        => fake()->numberBetween(0, 10),
        ];
    }
}
