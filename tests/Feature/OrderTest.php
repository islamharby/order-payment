<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected string $token;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->token = auth()->login($this->user);
    }

    /**
     * Test user can create an order.
     */
    public function test_user_can_create_order(): void
    {
        $response = $this->withHeader('Authorization', "Bearer {$this->token}")
            ->postJson('/api/orders', [
                'customer_name' => 'John Doe',
                'customer_email' => 'john@example.com',
                'items' => [
                    [
                        'product_name' => 'Product 1',
                        'quantity' => 2,
                        'price' => 10.50,
                    ],
                    [
                        'product_name' => 'Product 2',
                        'quantity' => 1,
                        'price' => 25.00,
                    ],
                ],
            ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'id',
                    'customer_name',
                    'customer_email',
                    'status',
                    'total',
                    'items',
                ],
            ]);

        $this->assertDatabaseHas('orders', [
            'customer_name' => 'John Doe',
            'customer_email' => 'john@example.com',
            'status' => 'pending',
            'total' => 46.00,
        ]);
    }

    /**
     * Test order creation validation.
     */
    public function test_order_creation_validation(): void
    {
        $response = $this->withHeader('Authorization', "Bearer {$this->token}")
            ->postJson('/api/orders', [
                'customer_name' => '',
                'customer_email' => 'invalid-email',
                'items' => [],
            ]);

        $response->assertStatus(422)
            ->assertJsonStructure([
                'success',
                'message',
                'errors',
            ]);
    }

    /**
     * Test user can view their orders.
     */
    public function test_user_can_view_orders(): void
    {
        Order::factory()->count(3)->create([
            'user_id' => $this->user->id,
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$this->token}")
            ->getJson('/api/orders');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'data' => [
                        '*' => ['id', 'customer_name', 'status', 'total'],
                    ],
                ],
            ]);
    }

    /**
     * Test user can filter orders by status.
     */
    public function test_user_can_filter_orders_by_status(): void
    {
        Order::factory()->create([
            'user_id' => $this->user->id,
            'status' => 'confirmed',
        ]);
        Order::factory()->create([
            'user_id' => $this->user->id,
            'status' => 'pending',
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$this->token}")
            ->getJson('/api/orders?status=confirmed');

        $response->assertStatus(200);
        $data = $response->json('data.data');
        $this->assertCount(1, $data);
        $this->assertEquals('confirmed', $data[0]['status']);
    }

    /**
     * Test user can view a specific order.
     */
    public function test_user_can_view_specific_order(): void
    {
        $order = Order::factory()->create([
            'user_id' => $this->user->id,
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$this->token}")
            ->getJson("/api/orders/{$order->id}");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => ['id', 'customer_name', 'items', 'payments'],
            ]);
    }

    /**
     * Test user can update an order.
     */
    public function test_user_can_update_order(): void
    {
        $order = Order::factory()->create([
            'user_id' => $this->user->id,
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$this->token}")
            ->putJson("/api/orders/{$order->id}", [
                'customer_name' => 'Updated Name',
                'status' => 'confirmed',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'customer_name' => 'Updated Name',
            'status' => 'confirmed',
        ]);
    }

    /**
     * Test user cannot update order with payments.
     */
    public function test_user_cannot_update_order_with_payments(): void
    {
        $order = Order::factory()->create([
            'user_id' => $this->user->id,
            'status' => 'confirmed',
        ]);

        Payment::factory()->create([
            'order_id' => $order->id,
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$this->token}")
            ->putJson("/api/orders/{$order->id}", [
                'customer_name' => 'Updated Name',
            ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'Cannot update order with associated payments',
            ]);
    }

    /**
     * Test user can delete an order without payments.
     */
    public function test_user_can_delete_order_without_payments(): void
    {
        $order = Order::factory()->create([
            'user_id' => $this->user->id,
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$this->token}")
            ->deleteJson("/api/orders/{$order->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        $this->assertDatabaseMissing('orders', [
            'id' => $order->id,
        ]);
    }

    /**
     * Test user cannot delete order with payments.
     */
    public function test_user_cannot_delete_order_with_payments(): void
    {
        $order = Order::factory()->create([
            'user_id' => $this->user->id,
        ]);

        Payment::factory()->create([
            'order_id' => $order->id,
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$this->token}")
            ->deleteJson("/api/orders/{$order->id}");

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'Cannot delete order with associated payments',
            ]);
    }
}
