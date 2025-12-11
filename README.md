# Order and Payment Management API

A Laravel-based RESTful API for managing orders and payments with an extensible payment gateway system using the Strategy pattern.

## Features

- **Order Management**: Create, read, update, and delete orders with status filtering
- **Payment Processing**: Process payments through multiple gateways (Credit Card, PayPal)
- **JWT Authentication**: Secure API endpoints with JWT tokens
- **Extensible Payment Gateways**: Easy to add new payment gateways using Strategy pattern
- **Business Rules**: Enforced validation (e.g., payments only for confirmed orders)
- **Comprehensive Testing**: Unit and feature tests included

## Requirements

- PHP >= 8.2
- Composer
- MySQL/PostgreSQL/SQLite
- Laravel 12.x

## Installation

1. Clone the repository:
```bash
git clone <repository-url>
cd new-task
```

2. Install dependencies:
```bash
composer install
```

3. Copy environment file:
```bash
cp .env.example .env
```

4. Generate application key:
```bash
php artisan key:generate
```

5. Generate JWT secret:
```bash
php artisan jwt:secret
```

6. Configure your database in `.env`:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=your_database
DB_USERNAME=your_username
DB_PASSWORD=your_password
```

7. Run migrations:
```bash
php artisan migrate
```

8. (Optional) Seed database:
```bash
php artisan db:seed
```

## Payment Gateway Configuration

Configure payment gateways in your `.env` file:

```env
# Credit Card Gateway
CREDIT_CARD_API_KEY=your_api_key
CREDIT_CARD_API_SECRET=your_api_secret
CREDIT_CARD_ENABLED=true

# PayPal Gateway
PAYPAL_CLIENT_ID=your_client_id
PAYPAL_CLIENT_SECRET=your_client_secret
PAYPAL_ENABLED=true
```

## API Endpoints

### Authentication

#### Register
```
POST /api/register
Content-Type: application/json

{
    "name": "John Doe",
    "email": "john@example.com",
    "password": "password123",
    "password_confirmation": "password123"
}
```

#### Login
```
POST /api/login
Content-Type: application/json

{
    "email": "john@example.com",
    "password": "password123"
}
```

#### Get Authenticated User
```
GET /api/me
Authorization: Bearer {token}
```

#### Logout
```
POST /api/logout
Authorization: Bearer {token}
```

### Orders

#### Create Order
```
POST /api/orders
Authorization: Bearer {token}
Content-Type: application/json

{
    "customer_name": "John Doe",
    "customer_email": "john@example.com",
    "items": [
        {
            "product_name": "Product 1",
            "quantity": 2,
            "price": 10.50
        },
        {
            "product_name": "Product 2",
            "quantity": 1,
            "price": 25.00
        }
    ]
}
```

#### List Orders
```
GET /api/orders?status=confirmed
Authorization: Bearer {token}
```

#### Get Order
```
GET /api/orders/{id}
Authorization: Bearer {token}
```

#### Update Order
```
PUT /api/orders/{id}
Authorization: Bearer {token}
Content-Type: application/json

{
    "customer_name": "Updated Name",
    "status": "confirmed"
}
```

#### Delete Order
```
DELETE /api/orders/{id}
Authorization: Bearer {token}
```

### Payments

#### Process Payment
```
POST /api/payments/process
Authorization: Bearer {token}
Content-Type: application/json

{
    "order_id": 1,
    "payment_method": "credit_card"
}
```

#### List Payments
```
GET /api/payments?order_id=1
Authorization: Bearer {token}
```

#### Get Payment
```
GET /api/payments/{id}
Authorization: Bearer {token}
```

## Adding a New Payment Gateway

To add a new payment gateway, follow these steps:

1. **Create the Gateway Class**

Create a new file in `app/Services/PaymentGateways/` (e.g., `StripeGateway.php`):

2. **Register the Gateway in Factory**

Update `app/Services/PaymentGatewayFactory.php`:

3. **Add Configuration**

Add to your `.env` file:
```env
STRIPE_API_KEY=your_stripe_api_key
STRIPE_ENABLED=true
```
That's it! Your new payment gateway is now integrated.

## Testing

Run the test suite:

```bash
php artisan test
```

Run specific test files:

```bash
php artisan test --filter AuthTest
php artisan test --filter OrderTest
php artisan test --filter PaymentTest
```

## API Documentation

A Postman collection is available in the `docs/` directory. Import it into Postman to test all endpoints with examples.
