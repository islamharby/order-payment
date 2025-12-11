<?php

namespace Tests\Unit;

use App\Services\PaymentGatewayFactory;
use App\Services\PaymentGateways\CreditCardGateway;
use App\Services\PaymentGateways\PayPalGateway;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class PaymentGatewayTest extends TestCase
{
    /**
     * Test CreditCardGateway can be created.
     */
    public function test_credit_card_gateway_can_be_created(): void
    {
        $gateway = PaymentGatewayFactory::create('credit_card');
        
        $this->assertInstanceOf(CreditCardGateway::class, $gateway);
        $this->assertEquals('credit_card', $gateway->getName());
    }

    /**
     * Test PayPalGateway can be created.
     */
    public function test_paypal_gateway_can_be_created(): void
    {
        $gateway = PaymentGatewayFactory::create('paypal');
        
        $this->assertInstanceOf(PayPalGateway::class, $gateway);
        $this->assertEquals('paypal', $gateway->getName());
    }

    /**
     * Test factory throws exception for invalid gateway.
     */
    public function test_factory_throws_exception_for_invalid_gateway(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage("Payment gateway 'invalid' is not supported");
        
        PaymentGatewayFactory::create('invalid');
    }

    /**
     * Test credit card gateway processes payment.
     */
    public function test_credit_card_gateway_processes_payment(): void
    {
        $gateway = new CreditCardGateway();
        $result = $gateway->processPayment(100.00);
        
        $this->assertIsArray($result);
        $this->assertArrayHasKey('success', $result);
        $this->assertArrayHasKey('transaction_id', $result);
        $this->assertArrayHasKey('message', $result);
        $this->assertArrayHasKey('gateway', $result);
        $this->assertEquals('credit_card', $result['gateway']);
    }

    /**
     * Test PayPal gateway processes payment.
     */
    public function test_paypal_gateway_processes_payment(): void
    {
        $gateway = new PayPalGateway();
        $result = $gateway->processPayment(100.00);
        
        $this->assertIsArray($result);
        $this->assertArrayHasKey('success', $result);
        $this->assertArrayHasKey('transaction_id', $result);
        $this->assertArrayHasKey('message', $result);
        $this->assertArrayHasKey('gateway', $result);
        $this->assertEquals('paypal', $result['gateway']);
    }

    /**
     * Test get available gateways.
     */
    public function test_get_available_gateways(): void
    {
        $gateways = PaymentGatewayFactory::getAvailableGateways();
        
        $this->assertIsArray($gateways);
        $this->assertContains('credit_card', $gateways);
        $this->assertContains('paypal', $gateways);
    }

    /**
     * Test is available gateway check.
     */
    public function test_is_available_gateway(): void
    {
        $this->assertTrue(PaymentGatewayFactory::isAvailable('credit_card'));
        $this->assertTrue(PaymentGatewayFactory::isAvailable('paypal'));
        $this->assertFalse(PaymentGatewayFactory::isAvailable('invalid'));
    }

    /**
     * Test gateway name is case insensitive.
     */
    public function test_gateway_name_case_insensitive(): void
    {
        $gateway1 = PaymentGatewayFactory::create('CREDIT_CARD');
        $gateway2 = PaymentGatewayFactory::create('CreditCard');
        $gateway3 = PaymentGatewayFactory::create('credit_card');
        
        $this->assertInstanceOf(CreditCardGateway::class, $gateway1);
        $this->assertInstanceOf(CreditCardGateway::class, $gateway2);
        $this->assertInstanceOf(CreditCardGateway::class, $gateway3);
    }
}
