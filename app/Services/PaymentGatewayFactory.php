<?php

namespace App\Services;

use App\Interfaces\PaymentGatewayInterface;
use App\Services\PaymentGateways\CreditCardGateway;
use App\Services\PaymentGateways\PayPalGateway;
use InvalidArgumentException;

class PaymentGatewayFactory
{
    /**
     * Create a payment gateway instance.
     *
     * @param string $gatewayName
     * @return PaymentGatewayInterface
     * @throws InvalidArgumentException
     */
    public static function create(string $gatewayName): PaymentGatewayInterface
    {
        return match (strtolower($gatewayName)) {
            'credit_card', 'creditcard' => new CreditCardGateway(),
            'paypal' => new PayPalGateway(),
            default => throw new InvalidArgumentException(
                "Payment gateway '{$gatewayName}' is not supported. Available gateways: credit_card, paypal"
            ),
        };
    }

    /**
     * Get all available gateways.
     *
     * @return array<string>
     */
    public static function getAvailableGateways(): array
    {
        return ['credit_card', 'paypal'];
    }

    /**
     * Check if a gateway is available.
     *
     * @param string $gatewayName
     * @return bool
     */
    public static function isAvailable(string $gatewayName): bool
    {
        return in_array(strtolower($gatewayName), self::getAvailableGateways());
    }
}

