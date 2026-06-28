<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tymon\JWTAuth\Facades\JWTAuth;

class OrderControllerTest extends TestCase
{
    use RefreshDatabase;

    protected string $token;
    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create authenticated user and get token
        $this->user = User::factory()->create();
        $this->token = JWTAuth::fromUser($this->user);
    }

    /** @test */
    public function it_creates_order_with_valid_data()
    {
        $orderData = [
            'user_name' => 'John Doe',
            'user_email' => 'john@example.com',
            'user_phone' => '1234567890',
            'items' => [
                [
                    'product_name' => 'Product A',
                    'quantity' => 2,
                    'price' => 10.00,
                ],
                [
                    'product_name' => 'Product B',
                    'quantity' => 1,
                    'price' => 15.00,
                ],
            ],
        ];

        $response = $this->withHeader('Authorization', "Bearer {$this->token}")
            ->postJson('/api/orders', $orderData);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'message',
                'data' => ['id', 'user_name', 'user_email', 'items', 'total', 'status', 'created_at', 'updated_at'],
            ]);

        $this->assertEquals(35.00, $response->json('data.total'));
        $this->assertEquals('pending', $response->json('data.status'));
    }

    /** @test */
    public function it_validates_required_fields_on_order_creation()
    {
        $response = $this->withHeader('Authorization', "Bearer {$this->token}")
            ->postJson('/api/orders', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['user_name', 'user_email', 'items']);
    }

    /** @test */
    public function it_validates_items_structure_on_order_creation()
    {
        $orderData = [
            'user_name' => 'John Doe',
            'user_email' => 'john@example.com',
            'items' => [
                [
                    'product_name' => 'Product A',
                    // Missing quantity and price
                ],
            ],
        ];

        $response = $this->withHeader('Authorization', "Bearer {$this->token}")
            ->postJson('/api/orders', $orderData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['items.0.quantity', 'items.0.price']);
    }

    /** @test */
    public function it_retrieves_single_order()
    {
        $order = Order::factory()->create();

        $response = $this->withHeader('Authorization', "Bearer {$this->token}")
            ->getJson("/api/orders/{$order->id}");

        $response->assertStatus(200)
            ->assertJson([
                'data' => [
                    'id' => $order->id,
                    'user_name' => $order->user_name,
                    'user_email' => $order->user_email,
                ],
            ]);
    }

    /** @test */
    public function it_returns_404_for_non_existent_order()
    {
        $response = $this->withHeader('Authorization', "Bearer {$this->token}")
            ->getJson('/api/orders/999999');

        $response->assertStatus(404)
            ->assertJson(['message' => 'Order not found.']);
    }

    /** @test */
    public function it_updates_existing_order()
    {
        $order = Order::factory()->create([
            'status' => OrderStatus::PENDING,
        ]);

        // Only status can be updated (to cancelled)
        $updateData = [
            'status' => 'cancelled',
        ];

        $response = $this->withHeader('Authorization', "Bearer {$this->token}")
            ->putJson("/api/orders/{$order->id}", $updateData);

        $response->assertStatus(200)
            ->assertJson([
                'data' => [
                    'status' => 'cancelled',
                ],
            ]);
    }

    /** @test */
    public function it_deletes_order_without_payments()
    {
        $order = Order::factory()->create();

        $response = $this->withHeader('Authorization', "Bearer {$this->token}")
            ->deleteJson("/api/orders/{$order->id}");

        $response->assertStatus(204);
        $this->assertDatabaseMissing('orders', ['id' => $order->id]);
    }

    /** @test */
    public function it_prevents_deletion_of_order_with_payments()
    {
        $order = Order::factory()->create();
        Payment::factory()->create(['order_id' => $order->id]);

        $response = $this->withHeader('Authorization', "Bearer {$this->token}")
            ->deleteJson("/api/orders/{$order->id}");

        $response->assertStatus(409)
            ->assertJson(['message' => 'Cannot delete order. Associated payments exist.']);
        
        $this->assertDatabaseHas('orders', ['id' => $order->id]);
    }

    /** @test */
    public function it_retrieves_paginated_orders()
    {
        Order::factory()->count(20)->create();

        $response = $this->withHeader('Authorization', "Bearer {$this->token}")
            ->getJson('/api/orders');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'message',
                'data',
                'pagination' => ['current_page', 'per_page', 'total', 'last_page'],
            ]);

        $this->assertEquals(15, count($response->json('data'))); // Default per_page
    }

    /** @test */
    public function it_filters_orders_by_status()
    {
        Order::factory()->count(5)->create(['status' => 'pending']);
        Order::factory()->count(3)->create(['status' => 'confirmed']);

        $response = $this->withHeader('Authorization', "Bearer {$this->token}")
            ->getJson('/api/orders?status=confirmed');

        $response->assertStatus(200);
        $this->assertEquals(3, count($response->json('data')));
    }

    /** @test */
    public function it_requires_authentication_for_all_order_endpoints()
    {
        $order = Order::factory()->create();

        // Test without Authorization header
        $this->getJson('/api/orders')->assertStatus(401);
        $this->postJson('/api/orders', [])->assertStatus(401);
        $this->getJson("/api/orders/{$order->id}")->assertStatus(401);
        $this->putJson("/api/orders/{$order->id}", [])->assertStatus(401);
        $this->deleteJson("/api/orders/{$order->id}")->assertStatus(401);
    }
}
