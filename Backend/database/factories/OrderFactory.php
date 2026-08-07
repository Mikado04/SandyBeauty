<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Order>
 */
class OrderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),

            // En production la référence se déduit de l'id après insertion ; ici
            // un compteur unique suffit et évite un second enregistrement.
            'reference' => 'SB-2026-' . fake()->unique()->numerify('######'),

            'status'   => OrderStatus::Pending,
            'total'    => 0,
            'currency' => 'FCFA',

            'customer_name'    => fake()->name(),
            'customer_phone'   => '+240 ' . fake()->numerify('## ## ## ##'),
            'customer_email'   => fake()->unique()->safeEmail(),
            'delivery_address' => fake()->address(),
            'notes'            => null,
        ];
    }

    public function withStatus(OrderStatus $statut): static
    {
        return $this->state(fn () => [
            'status'       => $statut,
            'confirmed_at' => in_array($statut, [OrderStatus::Confirmed, OrderStatus::Shipped, OrderStatus::Delivered], true)
                ? now()
                : null,
            'cancelled_at' => $statut === OrderStatus::Cancelled ? now() : null,
        ]);
    }
}
