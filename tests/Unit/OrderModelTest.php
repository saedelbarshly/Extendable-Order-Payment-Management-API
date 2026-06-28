<?php

namespace Tests\Unit;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderModelTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_can_create_an_order_with_proper_casts()
    {
        $items = [
            ['product_name' => 'Product A', 'quantity' => 2, 'price' => 10.50],
            ['product_name' => 'Product B', 'quantity' => 1, 'price' => 25.00],
        ];

        $order = Order::create([
            'user_name' => 'John Doe',
            'user_email' => 'john@example.com',
            'user_phone' => '1234567890',
            'items' => $items,
            'total' => 46.00,
            'status' => OrderStatus::PENDING,
        ]);

        $this->assertInstanceOf(Order::class, $order);
        $this->assertIsArray($order->items);
        $this->assertInstanceOf(OrderStatus::class, $order->status);
        $this->assertEquals(OrderStatus::PENDING, $order->status);
        $this->assertEquals(46.00, $order->total);
    }

    /** @test */
    public function it_can_cast_status_to_enum()
    {
        $order = Order::factory()->create(['status' => OrderStatus::CONFIRMED]);

        $this->assertInstanceOf(OrderStatus::class, $order->status);
        $this->assertEquals(OrderStatus::CONFIRMED, $order->status);
        $this->assertEquals('confirmed', $order->status->value);
    }

    /** @test */
    public function it_casts_items_to_array()
    {
        $items = [
            ['product_name' => 'Test Product', 'quantity' => 1, 'price' => 100.00],
        ];

        $order = Order::factory()->create(['items' => $items]);

        $this->assertIsArray($order->items);
        $this->assertCount(1, $order->items);
        $this->assertEquals('Test Product', $order->items[0]['product_name']);
    }

    /** @test */
    public function it_casts_total_to_decimal()
    {
        $order = Order::factory()->create(['total' => 123.456]);

        $this->assertEquals('123.46', $order->total);
    }

    /** @test */
    public function it_has_payments_relationship()
    {
        $order = Order::factory()->create();
        Payment::factory()->count(3)->create(['order_id' => $order->id]);

        $this->assertCount(3, $order->payments);
        $this->assertInstanceOf(Payment::class, $order->payments->first());
    }
}
