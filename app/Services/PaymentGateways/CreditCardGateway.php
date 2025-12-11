<?php

namespace App\Services\PaymentGateways;

use App\Interfaces\PaymentGatewayInterface;

class CreditCardGateway implements PaymentGatewayInterface
{
    protected array $config;

    public function __construct()
    {
        $this->config = [
            'api_key' => env('CREDIT_CARD_API_KEY', ''),
            'api_secret' => env('CREDIT_CARD_API_SECRET', ''),
            'enabled' => env('CREDIT_CARD_ENABLED', true),
        ];
    }

    public function processPayment(float $amount, array $data = []): array
    {
        // Simulate payment processing
        // In a real scenario, this would make an API call to the payment provider
        
        $success = $this->simulatePayment($amount, $data);
        
        return [
            'success' => $success,
            'transaction_id' => $this->generateTransactionId(),
            'message' => $success 
                ? 'Payment processed successfully via Credit Card' 
                : 'Payment processing failed',
            'gateway' => $this->getName(),
        ];
    }

    public function getName(): string
    {
        return 'credit_card';
    }

    public function isEnabled(): bool
    {
        return $this->config['enabled'] && !empty($this->config['api_key']);
    }

    /**
     * Simulate payment processing.
     * In production, this would be replaced with actual API calls.
     */
    protected function simulatePayment(float $amount, array $data): bool
    {
        // Simulate: 90% success rate for demo purposes
        // In real implementation, this would validate card details and process payment
        return rand(1, 10) <= 9;
    }

    /**
     * Generate a mock transaction ID.
     */
    protected function generateTransactionId(): string
    {
        return 'CC-' . strtoupper(uniqid());
    }
}

