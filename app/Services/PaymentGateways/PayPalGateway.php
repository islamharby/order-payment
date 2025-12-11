<?php

namespace App\Services\PaymentGateways;

use App\Interfaces\PaymentGatewayInterface;

class PayPalGateway implements PaymentGatewayInterface
{
    protected array $config;

    public function __construct()
    {
        $this->config = [
            'client_id' => env('PAYPAL_CLIENT_ID', ''),
            'client_secret' => env('PAYPAL_CLIENT_SECRET', ''),
            'enabled' => env('PAYPAL_ENABLED', true),
        ];
    }

    public function processPayment(float $amount, array $data = []): array
    {
        // Simulate payment processing
        // In a real scenario, this would make an API call to PayPal
        
        $success = $this->simulatePayment($amount, $data);
        
        return [
            'success' => $success,
            'transaction_id' => $this->generateTransactionId(),
            'message' => $success 
                ? 'Payment processed successfully via PayPal' 
                : 'Payment processing failed',
            'gateway' => $this->getName(),
        ];
    }

    public function getName(): string
    {
        return 'paypal';
    }

    public function isEnabled(): bool
    {
        return $this->config['enabled'] && !empty($this->config['client_id']);
    }

    /**
     * Simulate payment processing.
     * In production, this would be replaced with actual API calls.
     */
    protected function simulatePayment(float $amount, array $data): bool
    {
        // Simulate: 85% success rate for demo purposes
        // In real implementation, this would integrate with PayPal API
        return rand(1, 10) <= 8.5;
    }

    /**
     * Generate a mock transaction ID.
     */
    protected function generateTransactionId(): string
    {
        return 'PP-' . strtoupper(uniqid());
    }
}

