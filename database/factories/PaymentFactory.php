<?php

namespace Database\Factories;

use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Payment>
 */
class PaymentFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Payment::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'payment_method' => fake()->randomElement(['credit_card', 'paypal']),
            'payment_status' => fake()->randomElement([PaymentStatus::PENDING, PaymentStatus::SUCCESSFUL, PaymentStatus::FAILED]),
            'amount' => fake()->randomFloat(2, 10.00, 1000.00),
            'transaction_id' => fake()->optional()->uuid(),
            'payment_details' => [
                'card_number' => fake()->creditCardNumber(),
                'expiry_date' => fake()->creditCardExpirationDateString(),
            ],
            'gateway_response' => [
                'status' => 'success',
                'message' => 'Payment processed successfully',
            ],
        ];
    }

    /**
     * Indicate that the payment is pending.
     */
    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'payment_status' => PaymentStatus::PENDING,
        ]);
    }

    /**
     * Indicate that the payment is successful.
     */
    public function successful(): static
    {
        return $this->state(fn (array $attributes) => [
            'payment_status' => PaymentStatus::SUCCESSFUL,
            'transaction_id' => fake()->uuid(),
        ]);
    }

    /**
     * Indicate that the payment is failed.
     */
    public function failed(): static
    {
        return $this->state(fn (array $attributes) => [
            'payment_status' => PaymentStatus::FAILED,
            'transaction_id' => null,
        ]);
    }
}
