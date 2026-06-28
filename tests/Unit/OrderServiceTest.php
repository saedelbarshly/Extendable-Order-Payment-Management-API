<?php

namespace Tests\Unit;

use App\Contracts\OrderRepositoryInterface;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderServiceTest extends TestCase
{
    use RefreshDatabase;

    protected OrderService $orderService;
    protected OrderRepositoryInterface $orderRepository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->orderRepository = app(OrderRepositoryInterface::class);
        $this->orderService = new OrderService($this->orderRepository);
    }

    /**
     * Test order total calculation from items.
     */
    public function test_creates_order_with_calculated_total(): void
    {
        $data = [
            'user_name' => 'John Doe',
            'user_email' => 'john@example.com',
            'user_phone' => '1234567890',
            'items' => [
                ['product_name' => 'Product A', 'quantity' => 2, 'price' => 10.50],
                ['product_name' => 'Product B', 'quantity' => 3, 'price' => 5.00],
            ],
        ];

        $order = $this->orderService->createOrder($data);

        // Expected total: (2 * 10.50) + (3 * 5.00) = 21.00 + 15.00 = 36.00
        $this->assertEquals(36.00, $order->total);
        $this->assertEquals('John Doe', $order->user_name);
        $this->assertEquals('john@example.com', $order->user_email);
    }

    /**
     * Test that new orders are always created with "pending" status.
     */
    public function test_enforces_pending_status_on_order_creation(): void
    {
        $data = [
            'user_name' => 'Jane Doe',
            'user_email' => 'jane@example.com',
            'items' => [
                ['product_name' => 'Product C', 'quantity' => 1, 'price' => 50.00],
            ],
            'status' => OrderStatus::CONFIRMED, // Try to set confirmed status
        ];

        $order = $this->orderService->createOrder($data);

        // Status should be "pending" regardless of input
        $this->assertEquals(OrderStatus::PENDING, $order->status);
    }

    /**
     * Test that order total is recalculated when items are updated.
     */
    public function test_recalculates_total_when_items_updated(): void
    {
        // Create initial order
        $order = Order::factory()->create([
            'items' => [
                ['product_name' => 'Product X', 'quantity' => 1, 'price' => 20.00],
            ],
            'total' => 20.00,
        ]);

        // Update with new items
        $updatedData = [
            'items' => [
                ['product_name' => 'Product Y', 'quantity' => 2, 'price' => 15.00],
                ['product_name' => 'Product Z', 'quantity' => 1, 'price' => 10.00],
            ],
        ];

        $updatedOrder = $this->orderService->updateOrder($order->id, $updatedData);

        // Expected total: (2 * 15.00) + (1 * 10.00) = 30.00 + 10.00 = 40.00
        $this->assertEquals(40.00, $updatedOrder->total);
    }

    /**
     * Test that orders with associated payments cannot be deleted.
     */
    public function test_prevents_deletion_of_orders_with_payments(): void
    {
        // Create order with a payment
        $order = Order::factory()->create();
        Payment::factory()->create(['order_id' => $order->id]);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Cannot delete order. Associated payments exist.');
        $this->expectExceptionCode(409);

        $this->orderService->deleteOrder($order->id);
    }

    /**
     * Test that orders without payments can be deleted.
     */
    public function test_allows_deletion_of_orders_without_payments(): void
    {
        // Create order without payments
        $order = Order::factory()->create();

        $result = $this->orderService->deleteOrder($order->id);

        $this->assertTrue($result);
        $this->assertDatabaseMissing('orders', ['id' => $order->id]);
    }

    /**
     * Test total calculation with single item.
     */
    public function test_calculates_total_with_single_item(): void
    {
        $data = [
            'user_name' => 'Test User',
            'user_email' => 'test@example.com',
            'items' => [
                ['product_name' => 'Single Product', 'quantity' => 5, 'price' => 12.99],
            ],
        ];

        $order = $this->orderService->createOrder($data);

        // Expected total: 5 * 12.99 = 64.95
        $this->assertEquals(64.95, $order->total);
    }

    /**
     * Test total calculation with zero price.
     */
    public function test_calculates_total_with_zero_price(): void
    {
        $data = [
            'user_name' => 'Test User',
            'user_email' => 'test@example.com',
            'items' => [
                ['product_name' => 'Free Item', 'quantity' => 3, 'price' => 0.00],
            ],
        ];

        $order = $this->orderService->createOrder($data);

        $this->assertEquals(0.00, $order->total);
    }

    /**
     * Test total calculation with large quantities.
     */
    public function test_calculates_total_with_large_quantities(): void
    {
        $data = [
            'user_name' => 'Test User',
            'user_email' => 'test@example.com',
            'items' => [
                ['product_name' => 'Bulk Item', 'quantity' => 100, 'price' => 2.50],
            ],
        ];

        $order = $this->orderService->createOrder($data);

        // Expected total: 100 * 2.50 = 250.00
        $this->assertEquals(250.00, $order->total);
    }
}
