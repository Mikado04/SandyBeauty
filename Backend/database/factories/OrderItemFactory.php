<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\OrderItem>
 */
class OrderItemFactory extends Factory
{
    public function definition(): array
    {
        $prix     = fake()->numberBetween(10, 60) * 500;
        $quantite = fake()->numberBetween(1, 3);

        return [
            'order_id'           => Order::factory(),
            'product_id'         => Product::factory(),
            'product_variant_id' => null,

            'product_name' => ucfirst(fake()->words(3, true)),
            'product_code' => 'SB-' . fake()->unique()->numerify('####'),
            'variant_name' => null,

            'unit_price' => $prix,
            'quantity'   => $quantite,
            'line_total' => bcmul((string) $prix, (string) $quantite, 2),
        ];
    }
}
