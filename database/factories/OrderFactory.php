<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Order>
 */
class OrderFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Order::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $items = collect(range(1, fake()->numberBetween(1, 5)))->map(function () {
            return [
                'product_name' => fake()->words(3, true),
                'quantity' => fake()->numberBetween(1, 10),
                'price' => fake()->randomFloat(2, 10.00, 500.00),
            ];
        })->toArray();

        $total = collect($items)->sum(fn($item) => $item['quantity'] * $item['price']);

        return [
            'user_name' => fake()->name(),
            'user_email' => fake()->safeEmail(),
            'user_phone' => fake()->optional()->phoneNumber(),
            'items' => $items,
            'total' => round($total, 2),
            'status' => fake()->randomElement([OrderStatus::PENDING, OrderStatus::CONFIRMED, OrderStatus::CANCELLED]),
        ];
    }

    /**
     * Indicate that the order is pending.
     */
    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => OrderStatus::PENDING,
        ]);
    }

    /**
     * Indicate that the order is confirmed.
     */
    public function confirmed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => OrderStatus::CONFIRMED,
        ]);
    }

    /**
     * Indicate that the order is cancelled.
     */
    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => OrderStatus::CANCELLED,
        ]);
    }
}
