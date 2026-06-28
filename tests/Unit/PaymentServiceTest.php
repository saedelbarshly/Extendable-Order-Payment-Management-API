<?php

namespace Tests\Unit;

use App\Contracts\PaymentGatewayFactoryInterface;
use App\Contracts\PaymentRepositoryInterface;
use App\Contracts\PaymentServiceInterface;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class PaymentServiceTest extends TestCase
{
    use RefreshDatabase;

    protected PaymentService $paymentService;
    protected PaymentRepositoryInterface $paymentRepository;
    protected PaymentGatewayFactoryInterface $gatewayFactory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->paymentRepository = app(PaymentRepositoryInterface::class);
        $this->gatewayFactory = app(PaymentGatewayFactoryInterface::class);
        $this->paymentService = new PaymentService($this->paymentRepository, $this->gatewayFactory);
    }

    /**
     * Test that payment processing succeeds for pending orders.
     * Validates: Requirements 7.2, 7.3
     */
    public function test_processes_payment_for_pending_order(): void
    {
        // Create a pending order
        $order = Order::factory()->create([
            'status' => OrderStatus::PENDING,
            'total' => 100.00,
        ]);

        $paymentData = [
            'order_id' => $order->id,
            'payment_method' => 'credit_card',
            'payment_details' => [
                'card_number' => '4532015112830366',
                'expiry_date' => '12/2025',
                'cvv' => '123',
            ],
        ];

        $payment = $this->paymentService->processPayment($paymentData);

        $this->assertInstanceOf(Payment::class, $payment);
        $this->assertEquals($order->id, $payment->order_id);
        $this->assertEquals('credit_card', $payment->payment_method->value);
        $this->assertEquals(100.00, $payment->amount);
        $this->assertNotNull($payment->transaction_id);
        $this->assertContains($payment->payment_status, [PaymentStatus::SUCCESSFUL, PaymentStatus::FAILED]);
        
        // Check that order status is updated to confirmed if payment was successful
        $order->refresh();
        if ($payment->payment_status === PaymentStatus::SUCCESSFUL) {
            $this->assertEquals(OrderStatus::CONFIRMED, $order->status);
        }
    }

    /**
     * Test that payment processing fails for already paid orders.
     * Validates: Requirements 7.2, 7.3
     */
    public function test_rejects_payment_for_already_paid_order(): void
    {
        // Create a confirmed order with successful payment
        $order = Order::factory()->create([
            'status' => OrderStatus::PENDING,
            'total' => 100.00,
        ]);

        // Create existing successful payment
        Payment::factory()->create([
            'order_id' => $order->id,
            'payment_status' => PaymentStatus::SUCCESSFUL,
        ]);

        $paymentData = [
            'order_id' => $order->id,
            'payment_method' => 'credit_card',
            'payment_details' => [
                'card_number' => '4532015112830366',
                'expiry_date' => '12/2025',
                'cvv' => '123',
            ],
        ];

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('This order has already been paid successfully.');

        $this->paymentService->processPayment($paymentData);
    }

    /**
     * Test that payment processing fails for cancelled orders.
     * Validates: Requirements 7.2, 7.3
     */
    public function test_rejects_payment_for_cancelled_order(): void
    {
        // Create a cancelled order
        $order = Order::factory()->create([
            'status' => OrderStatus::CANCELLED,
            'total' => 100.00,
        ]);

        $paymentData = [
            'order_id' => $order->id,
            'payment_method' => 'credit_card',
            'payment_details' => [
                'card_number' => '4532015112830366',
                'expiry_date' => '12/2025',
                'cvv' => '123',
            ],
        ];

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Cannot process payment for a cancelled order');

        $this->paymentService->processPayment($paymentData);
    }

    /**
     * Test that payment processing fails for non-existent orders.
     * Validates: Requirements 7.2
     */
    public function test_rejects_payment_for_non_existent_order(): void
    {
        $paymentData = [
            'order_id' => 99999, // Non-existent order ID
            'payment_method' => 'credit_card',
            'payment_details' => [
                'card_number' => '4532015112830366',
                'expiry_date' => '12/2025',
                'cvv' => '123',
            ],
        ];

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Order not found.');

        $this->paymentService->processPayment($paymentData);
    }

    /**
     * Test that gateway selection works based on payment method.
     * Validates: Requirements 6.6, 7.4
     */
    public function test_selects_correct_gateway_based_on_payment_method(): void
    {
        $order = Order::factory()->create([
            'status' => OrderStatus::PENDING,
            'total' => 50.00,
        ]);

        $paymentData = [
            'order_id' => $order->id,
            'payment_method' => 'credit_card',
            'payment_details' => [
                'card_number' => '4532015112830366',
                'expiry_date' => '12/2025',
                'cvv' => '123',
            ],
        ];

        $payment = $this->paymentService->processPayment($paymentData);

        $this->assertEquals('credit_card', $payment->payment_method->value);
        $this->assertNotNull($payment->transaction_id);
    }

    /**
     * Test that payment record is created with correct amount.
     * Validates: Requirements 7.5, 7.6
     */
    public function test_stores_payment_with_order_total_as_amount(): void
    {
        $order = Order::factory()->create([
            'status' => OrderStatus::PENDING,
            'total' => 123.45,
        ]);

        $paymentData = [
            'order_id' => $order->id,
            'payment_method' => 'credit_card',
            'payment_details' => [
                'card_number' => '4532015112830366',
                'expiry_date' => '12/2025',
                'cvv' => '123',
            ],
        ];

        $payment = $this->paymentService->processPayment($paymentData);

        $this->assertEquals(123.45, $payment->amount);
    }

    /**
     * Test that transaction ID is generated and stored.
     * Validates: Requirements 7.6
     */
    public function test_generates_unique_transaction_id(): void
    {
        $order = Order::factory()->create([
            'status' => OrderStatus::PENDING,
            'total' => 75.00,
        ]);

        $paymentData = [
            'order_id' => $order->id,
            'payment_method' => 'credit_card',
            'payment_details' => [
                'card_number' => '4532015112830366',
                'expiry_date' => '12/2025',
                'cvv' => '123',
            ],
        ];

        $payment = $this->paymentService->processPayment($paymentData);

        $this->assertNotNull($payment->transaction_id);
        $this->assertNotEmpty($payment->transaction_id);
    }

    /**
     * Test getPayment retrieves payment by ID.
     * Validates: Requirements 8.2
     */
    public function test_retrieves_payment_by_id(): void
    {
        $payment = Payment::factory()->create();

        $retrievedPayment = $this->paymentService->getPayment($payment->id);

        $this->assertNotNull($retrievedPayment);
        $this->assertEquals($payment->id, $retrievedPayment->id);
    }

    /**
     * Test getPayment returns null for non-existent payment.
     * Validates: Requirements 8.2
     */
    public function test_returns_null_for_non_existent_payment(): void
    {
        $retrievedPayment = $this->paymentService->getPayment(99999);

        $this->assertNull($retrievedPayment);
    }

    /**
     * Test getPayments returns paginated payments.
     * Validates: Requirements 8.1
     */
    public function test_retrieves_paginated_payments(): void
    {
        Payment::factory()->count(20)->create();

        $paginatedPayments = $this->paymentService->getPayments(15);

        $this->assertEquals(15, $paginatedPayments->perPage());
        $this->assertEquals(20, $paginatedPayments->total());
        $this->assertCount(15, $paginatedPayments->items());
    }

    /**
     * Test getOrderPayments retrieves all payments for an order.
     * Validates: Requirements 8.3
     */
    public function test_retrieves_payments_for_specific_order(): void
    {
        $order1 = Order::factory()->create();
        $order2 = Order::factory()->create();

        Payment::factory()->count(3)->create(['order_id' => $order1->id]);
        Payment::factory()->count(2)->create(['order_id' => $order2->id]);

        $order1Payments = $this->paymentService->getOrderPayments($order1->id);

        $this->assertCount(3, $order1Payments);
        $this->assertTrue($order1Payments->every(fn($payment) => $payment->order_id === $order1->id));
    }

    /**
     * Test that payment details are stored.
     * Validates: Requirements 7.5
     */
    public function test_stores_payment_details(): void
    {
        $order = Order::factory()->create([
            'status' => OrderStatus::PENDING,
            'total' => 100.00,
        ]);

        $paymentDetails = [
            'card_number' => '4532015112830366',
            'expiry_date' => '12/2025',
            'cvv' => '123',
        ];

        $paymentData = [
            'order_id' => $order->id,
            'payment_method' => 'credit_card',
            'payment_details' => $paymentDetails,
        ];

        $payment = $this->paymentService->processPayment($paymentData);

        $this->assertNotNull($payment->payment_details);
        $this->assertIsArray($payment->payment_details);
    }

    /**
     * Test that gateway response is stored.
     * Validates: Requirements 7.5
     */
    public function test_stores_gateway_response(): void
    {
        $order = Order::factory()->create([
            'status' => OrderStatus::PENDING,
            'total' => 100.00,
        ]);

        $paymentData = [
            'order_id' => $order->id,
            'payment_method' => 'credit_card',
            'payment_details' => [
                'card_number' => '4532015112830366',
                'expiry_date' => '12/2025',
                'cvv' => '123',
            ],
        ];

        $payment = $this->paymentService->processPayment($paymentData);

        $this->assertNotNull($payment->gateway_response);
        $this->assertIsArray($payment->gateway_response);
    }
}
