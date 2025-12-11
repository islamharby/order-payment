<?php

namespace App\Interfaces;

interface PaymentGatewayInterface
{
    /**
     * Process a payment.
     *
     * @param float $amount
     * @param array $data
     * @return array
     */
    public function processPayment(float $amount, array $data = []): array;

    /**
     * Get the gateway name.
     *
     * @return string
     */
    public function getName(): string;

    /**
     * Check if gateway is enabled.
     *
     * @return bool
     */
    public function isEnabled(): bool;
}

