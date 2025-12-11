<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Str;

class PaymentService
{
    protected PaymentGatewayFactory $gatewayFactory;

    public function __construct(PaymentGatewayFactory $gatewayFactory)
    {
        $this->gatewayFactory = $gatewayFactory;
    }

    /**
     * Process payment for an order.
     *
     * @param Order $order
     * @param string $paymentMethod
     * @param array $data
     * @return Payment
     * @throws \Exception
     */
    public function processPayment(Order $order, string $paymentMethod, array $data = []): Payment
    {
        // Validate order status
        if (!$order->isConfirmed()) {
            throw new \Exception('Payments can only be processed for orders in confirmed status.');
        }

        // Get gateway
        $gateway = $this->gatewayFactory->create($paymentMethod);

        if (!$gateway->isEnabled()) {
            throw new \Exception("Payment gateway '{$paymentMethod}' is not enabled.");
        }

        // Process payment through gateway
        $result = $gateway->processPayment($order->total, $data);

        // Create payment record
        $payment = Payment::create([
            'payment_id' => $this->generatePaymentId(),
            'order_id' => $order->id,
            'status' => $result['success'] ? 'successful' : 'failed',
            'payment_method' => $paymentMethod,
            'amount' => $order->total,
            'gateway_response' => $result,
        ]);

        return $payment;
    }

    /**
     * Generate a unique payment ID.
     *
     * @return string
     */
    protected function generatePaymentId(): string
    {
        do {
            $paymentId = 'PAY-' . strtoupper(Str::random(12));
        } while (Payment::where('payment_id', $paymentId)->exists());

        return $paymentId;
    }
}

