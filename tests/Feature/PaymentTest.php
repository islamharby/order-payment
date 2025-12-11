<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentTest extends TestCase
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
     * Test user can process payment for confirmed order.
     */
    public function test_user_can_process_payment_for_confirmed_order(): void
    {
        $order = Order::factory()->create([
            'user_id' => $this->user->id,
            'status' => 'confirmed',
            'total' => 100.00,
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$this->token}")
            ->postJson('/api/payments/process', [
                'order_id' => $order->id,
                'payment_method' => 'credit_card',
            ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'id',
                    'payment_id',
                    'order_id',
                    'status',
                    'payment_method',
                    'amount',
                ],
            ]);

        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id,
            'payment_method' => 'credit_card',
        ]);
    }

    /**
     * Test user cannot process payment for pending order.
     */
    public function test_user_cannot_process_payment_for_pending_order(): void
    {
        $order = Order::factory()->create([
            'user_id' => $this->user->id,
            'status' => 'pending',
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$this->token}")
            ->postJson('/api/payments/process', [
                'order_id' => $order->id,
                'payment_method' => 'credit_card',
            ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'Payments can only be processed for orders in confirmed status.',
            ]);
    }

    /**
     * Test payment processing validation.
     */
    public function test_payment_processing_validation(): void
    {
        $response = $this->withHeader('Authorization', "Bearer {$this->token}")
            ->postJson('/api/payments/process', [
                'order_id' => 999,
                'payment_method' => 'invalid_method',
            ]);

        $response->assertStatus(422)
            ->assertJsonStructure([
                'success',
                'message',
                'errors',
            ]);
    }

    /**
     * Test user can view payments.
     */
    public function test_user_can_view_payments(): void
    {
        $order = Order::factory()->create([
            'user_id' => $this->user->id,
        ]);

        Payment::factory()->count(3)->create([
            'order_id' => $order->id,
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$this->token}")
            ->getJson('/api/payments');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'data' => [
                        '*' => ['id', 'payment_id', 'order_id', 'status'],
                    ],
                ],
            ]);
    }

    /**
     * Test user can filter payments by order_id.
     */
    public function test_user_can_filter_payments_by_order_id(): void
    {
        $order1 = Order::factory()->create(['user_id' => $this->user->id]);
        $order2 = Order::factory()->create(['user_id' => $this->user->id]);

        Payment::factory()->create(['order_id' => $order1->id]);
        Payment::factory()->create(['order_id' => $order2->id]);

        $response = $this->withHeader('Authorization', "Bearer {$this->token}")
            ->getJson("/api/payments?order_id={$order1->id}");

        $response->assertStatus(200);
        $data = $response->json('data.data');
        $this->assertCount(1, $data);
        $this->assertEquals($order1->id, $data[0]['order_id']);
    }

    /**
     * Test user can view a specific payment.
     */
    public function test_user_can_view_specific_payment(): void
    {
        $order = Order::factory()->create([
            'user_id' => $this->user->id,
        ]);

        $payment = Payment::factory()->create([
            'order_id' => $order->id,
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$this->token}")
            ->getJson("/api/payments/{$payment->id}");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => ['id', 'payment_id', 'order', 'status'],
            ]);
    }

    /**
     * Test payment processing with PayPal gateway.
     */
    public function test_payment_processing_with_paypal_gateway(): void
    {
        $order = Order::factory()->create([
            'user_id' => $this->user->id,
            'status' => 'confirmed',
            'total' => 150.00,
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$this->token}")
            ->postJson('/api/payments/process', [
                'order_id' => $order->id,
                'payment_method' => 'paypal',
            ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id,
            'payment_method' => 'paypal',
        ]);
    }
}
