<?php

namespace Database\Factories;

use App\Models\ProductCollection;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class CategoryFactory extends Factory
{
    public function definition(): array
    {
        $suffix = fake()->unique()->numberBetween(1, 999999);
        $name   = ucfirst(fake()->words(2, true));

        return [
            'collection_id'  => ProductCollection::factory(),
            'name'           => $name,
            'slug'           => Str::slug($name) . '-' . $suffix,
            'icon'           => fake()->randomElement(['🧴', '💧', '🌿', '✨']),
            'products_count' => 0,
            'sort_order'     => fake()->numberBetween(0, 10),
        ];
    }
}
