# Guide: Adding a New Payment Gateway

This guide explains how to add a new payment gateway to the system using the Strategy pattern.

## Step-by-Step Instructions

### Step 1: Create the Gateway Class

Create a new file in `app/Services/PaymentGateways/` directory. For example, `StripeGateway.php`:

```php
<?php

namespace App\Services\PaymentGateways;

use App\Contracts\PaymentGatewayInterface;

class StripeGateway implements PaymentGatewayInterface
{
    protected array $config;

    public function __construct()
    {
        $this->config = [
            'api_key' => env('STRIPE_API_KEY', ''),
            'secret_key' => env('STRIPE_SECRET_KEY', ''),
            'enabled' => env('STRIPE_ENABLED', true),
        ];
    }

    public function processPayment(float $amount, array $data = []): array
    {
        // Implement your payment processing logic here
        // This is where you would make API calls to Stripe
        
        $success = $this->processStripePayment($amount, $data);
        
        return [
            'success' => $success,
            'transaction_id' => $this->generateTransactionId(),
            'message' => $success 
                ? 'Payment processed successfully via Stripe' 
                : 'Payment processing failed',
            'gateway' => $this->getName(),
        ];
    }

    public function getName(): string
    {
        return 'stripe';
    }

    public function isEnabled(): bool
    {
        return $this->config['enabled'] && !empty($this->config['api_key']);
    }

    /**
     * Process payment through Stripe API
     */
    protected function processStripePayment(float $amount, array $data): bool
    {
        // Your Stripe API integration code here
        // Example:
        // $stripe = new \Stripe\StripeClient($this->config['secret_key']);
        // $charge = $stripe->charges->create([...]);
        // return $charge->status === 'succeeded';
        
        // For now, return a simulated result
        return true;
    }

    /**
     * Generate a unique transaction ID
     */
    protected function generateTransactionId(): string
    {
        return 'STR-' . strtoupper(uniqid());
    }
}
```

### Step 2: Register the Gateway in Factory

Update `app/Services/PaymentGatewayFactory.php`:

**Add to the `create()` method:**
```php
public static function create(string $gatewayName): PaymentGatewayInterface
{
    return match (strtolower($gatewayName)) {
        'credit_card', 'creditcard' => new CreditCardGateway(),
        'paypal' => new PayPalGateway(),
        'stripe' => new StripeGateway(), // Add this line
        default => throw new InvalidArgumentException(
            "Payment gateway '{$gatewayName}' is not supported. Available gateways: credit_card, paypal, stripe"
        ),
    };
}
```

**Update the `getAvailableGateways()` method:**
```php
public static function getAvailableGateways(): array
{
    return ['credit_card', 'paypal', 'stripe']; // Add 'stripe'
}
```

### Step 3: Add Configuration to .env

Add your gateway configuration to the `.env` file:

```env
# Stripe Gateway Configuration
STRIPE_API_KEY=sk_test_your_api_key_here
STRIPE_SECRET_KEY=sk_test_your_secret_key_here
STRIPE_ENABLED=true
```

### Step 4: Update Validation Rules

Update the validation in `app/Http/Controllers/PaymentController.php`:

```php
$validator = Validator::make($request->all(), [
    'order_id' => 'required|integer|exists:orders,id',
    'payment_method' => 'required|string|in:credit_card,paypal,stripe', // Add 'stripe'
]);
```

### Step 5: Test Your Gateway

Create a test to verify your gateway works:

```php
// In tests/Unit/PaymentGatewayTest.php or create a new test file

public function test_stripe_gateway_can_be_created(): void
{
    $gateway = PaymentGatewayFactory::create('stripe');
    
    $this->assertInstanceOf(StripeGateway::class, $gateway);
    $this->assertEquals('stripe', $gateway->getName());
}

public function test_stripe_gateway_processes_payment(): void
{
    $gateway = new StripeGateway();
    $result = $gateway->processPayment(100.00);
    
    $this->assertIsArray($result);
    $this->assertArrayHasKey('success', $result);
    $this->assertEquals('stripe', $result['gateway']);
}
```

## Key Points

1. **Interface Compliance**: Your gateway must implement `PaymentGatewayInterface` which requires:
   - `processPayment(float $amount, array $data = []): array`
   - `getName(): string`
   - `isEnabled(): bool`

2. **Return Format**: The `processPayment()` method must return an array with:
   - `success` (bool): Whether payment was successful
   - `transaction_id` (string): Unique transaction identifier
   - `message` (string): Human-readable message
   - `gateway` (string): Gateway name

3. **Configuration**: Use environment variables for sensitive data like API keys

4. **Error Handling**: Handle API failures gracefully and return appropriate error messages

## Example: Complete Stripe Integration

Here's a more complete example using the Stripe PHP SDK:

```php
<?php

namespace App\Services\PaymentGateways;

use App\Contracts\PaymentGatewayInterface;
use Stripe\Stripe;
use Stripe\Charge;
use Stripe\Exception\ApiErrorException;

class StripeGateway implements PaymentGatewayInterface
{
    protected array $config;

    public function __construct()
    {
        $this->config = [
            'secret_key' => env('STRIPE_SECRET_KEY', ''),
            'enabled' => env('STRIPE_ENABLED', true),
        ];
        
        Stripe::setApiKey($this->config['secret_key']);
    }

    public function processPayment(float $amount, array $data = []): array
    {
        try {
            $charge = Charge::create([
                'amount' => (int)($amount * 100), // Convert to cents
                'currency' => 'usd',
                'source' => $data['token'] ?? null,
                'description' => $data['description'] ?? 'Order payment',
            ]);

            return [
                'success' => $charge->status === 'succeeded',
                'transaction_id' => $charge->id,
                'message' => $charge->status === 'succeeded' 
                    ? 'Payment processed successfully via Stripe' 
                    : 'Payment processing failed',
                'gateway' => $this->getName(),
                'charge' => $charge->toArray(),
            ];
        } catch (ApiErrorException $e) {
            return [
                'success' => false,
                'transaction_id' => null,
                'message' => 'Stripe API Error: ' . $e->getMessage(),
                'gateway' => $this->getName(),
                'error' => $e->getMessage(),
            ];
        }
    }

    public function getName(): string
    {
        return 'stripe';
    }

    public function isEnabled(): bool
    {
        return $this->config['enabled'] && !empty($this->config['secret_key']);
    }
}
```

## Testing Your Integration

After adding your gateway:

1. Run unit tests: `php artisan test --filter PaymentGatewayTest`
2. Test via API: Use Postman to process a payment with your new gateway
3. Check logs: Monitor application logs for any errors

## Summary

Adding a new payment gateway requires:
- ✅ Creating a gateway class implementing `PaymentGatewayInterface`
- ✅ Registering it in `PaymentGatewayFactory`
- ✅ Adding configuration to `.env`
- ✅ Updating validation rules
- ✅ Writing tests

The Strategy pattern ensures that adding new gateways doesn't require changes to existing code, making the system highly extensible.

