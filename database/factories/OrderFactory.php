<?php

namespace Database\Factories;

use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_number' => fake()->unique()->bothify('ORD-########'),
            'customer_name' => fake()->name(),
            'customer_email' => fake()->safeEmail(),
            'total_amount' => fake()->randomFloat(2, 10000, 1000000),
            'status' => fake()->randomElement(['pending', 'completed', 'cancelled']),
        ];
    }

    public function withItems(int $count = 1): static
    {
        return $this->has(OrderItemFactory::new()->count($count), 'items')->afterCreating(function (Order $order): void {
            $order->update(['total_amount' => $order->items()->sum('subtotal')]);
        });
    }
}
