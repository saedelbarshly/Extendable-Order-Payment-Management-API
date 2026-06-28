<?php

namespace Tests\Unit;

use App\Contracts\OrderRepositoryInterface;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Tests\TestCase;

class OrderRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private OrderRepositoryInterface $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = app(OrderRepositoryInterface::class);
    }

    /** @test */
    public function it_can_create_an_order()
    {
        $data = [
            'user_name' => 'John Doe',
            'user_email' => 'john@example.com',
            'user_phone' => '1234567890',
            'items' => [
                ['product_name' => 'Product A', 'quantity' => 2, 'price' => 10.00],
            ],
            'total' => 20.00,
            'status' => OrderStatus::PENDING,
        ];

        $order = $this->repository->create($data);

        $this->assertInstanceOf(Order::class, $order);
        $this->assertDatabaseHas('orders', [
            'user_email' => 'john@example.com',
            'total' => 20.00,
        ]);
    }

    /** @test */
    public function it_can_update_an_order()
    {
        $order = Order::factory()->create(['user_name' => 'Old Name']);

        $updatedOrder = $this->repository->update($order->id, [
            'user_name' => 'New Name',
        ]);

        $this->assertEquals('New Name', $updatedOrder->user_name);
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'user_name' => 'New Name',
        ]);
    }

    /** @test */
    public function it_can_delete_an_order()
    {
        $order = Order::factory()->create();

        $result = $this->repository->delete($order->id);

        $this->assertTrue($result);
        $this->assertDatabaseMissing('orders', ['id' => $order->id]);
    }

    /** @test */
    public function it_can_find_an_order_by_id()
    {
        $order = Order::factory()->create();

        $foundOrder = $this->repository->find($order->id);

        $this->assertInstanceOf(Order::class, $foundOrder);
        $this->assertEquals($order->id, $foundOrder->id);
    }

    /** @test */
    public function it_returns_null_for_non_existent_order()
    {
        $foundOrder = $this->repository->find(99999);

        $this->assertNull($foundOrder);
    }

    /** @test */
    public function it_can_find_order_with_payments()
    {
        $order = Order::factory()->create();
        Payment::factory()->count(2)->create(['order_id' => $order->id]);

        $foundOrder = $this->repository->findWithPayments($order->id);

        $this->assertInstanceOf(Order::class, $foundOrder);
        $this->assertCount(2, $foundOrder->payments);
    }

    /** @test */
    public function it_can_paginate_orders()
    {
        Order::factory()->count(20)->create();

        $paginator = $this->repository->paginate([], 10);

        $this->assertInstanceOf(LengthAwarePaginator::class, $paginator);
        $this->assertEquals(10, $paginator->perPage());
        $this->assertEquals(20, $paginator->total());
    }

    /** @test */
    public function it_can_filter_orders_by_status()
    {
        Order::factory()->count(5)->create(['status' => OrderStatus::PENDING]);
        Order::factory()->count(3)->create(['status' => OrderStatus::CONFIRMED]);
        Order::factory()->count(2)->create(['status' => OrderStatus::CANCELLED]);

        $pendingOrders = $this->repository->paginate(['status' => 'pending'], 15);
        $confirmedOrders = $this->repository->paginate(['status' => 'confirmed'], 15);

        $this->assertEquals(5, $pendingOrders->total());
        $this->assertEquals(3, $confirmedOrders->total());
    }

    /** @test */
    public function it_returns_all_orders_when_no_filter_applied()
    {
        Order::factory()->count(5)->create(['status' => OrderStatus::PENDING]);
        Order::factory()->count(3)->create(['status' => OrderStatus::CONFIRMED]);

        $allOrders = $this->repository->paginate([], 15);

        $this->assertEquals(8, $allOrders->total());
    }

    /** @test */
    public function it_orders_by_created_at_desc()
    {
        $firstOrder = Order::factory()->create(['created_at' => now()->subDays(2)]);
        $secondOrder = Order::factory()->create(['created_at' => now()->subDay()]);
        $thirdOrder = Order::factory()->create(['created_at' => now()]);

        $orders = $this->repository->paginate([], 15);

        $this->assertEquals($thirdOrder->id, $orders->items()[0]->id);
        $this->assertEquals($secondOrder->id, $orders->items()[1]->id);
        $this->assertEquals($firstOrder->id, $orders->items()[2]->id);
    }
}
