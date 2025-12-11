# API Documentation

## Base URL
```
http://localhost:8000/api
```

## Authentication

All protected endpoints require a JWT token in the Authorization header:
```
Authorization: Bearer {your_jwt_token}
```

---

## Authentication Endpoints

### Register User

**Endpoint:** `POST /api/register`

**Description:** Register a new user account

**Request Body:**
```json
{
    "name": "John Doe",
    "email": "john@example.com",
    "password": "password123",
    "password_confirmation": "password123"
}
```

**Success Response (201):**
```json
{
    "success": true,
    "message": "User registered successfully",
    "data": {
        "user": {
            "id": 1,
            "name": "John Doe",
            "email": "john@example.com"
        },
        "token": "eyJ0eXAiOiJKV1QiLCJhbGc...",
        "token_type": "bearer"
    }
}
```

**Error Response (422):**
```json
{
    "success": false,
    "message": "Validation errors",
    "errors": {
        "email": ["The email has already been taken."],
        "password": ["The password confirmation does not match."]
    }
}
```

---

### Login

**Endpoint:** `POST /api/login`

**Description:** Login and receive JWT token

**Request Body:**
```json
{
    "email": "john@example.com",
    "password": "password123"
}
```

**Success Response (200):**
```json
{
    "success": true,
    "message": "Login successful",
    "data": {
        "user": {
            "id": 1,
            "name": "John Doe",
            "email": "john@example.com"
        },
        "token": "eyJ0eXAiOiJKV1QiLCJhbGc...",
        "token_type": "bearer"
    }
}
```

**Error Response (401):**
```json
{
    "success": false,
    "message": "Invalid email or password"
}
```

---

### Get Authenticated User

**Endpoint:** `GET /api/me`

**Description:** Get current authenticated user information

**Headers:**
```
Authorization: Bearer {token}
```

**Success Response (200):**
```json
{
    "success": true,
    "data": {
        "user": {
            "id": 1,
            "name": "John Doe",
            "email": "john@example.com"
        }
    }
}
```

---

### Logout

**Endpoint:** `POST /api/logout`

**Description:** Logout and invalidate JWT token

**Headers:**
```
Authorization: Bearer {token}
```

**Success Response (200):**
```json
{
    "success": true,
    "message": "Successfully logged out"
}
```

---

## Order Endpoints

### Create Order

**Endpoint:** `POST /api/orders`

**Description:** Create a new order with items. Total is automatically calculated.

**Headers:**
```
Authorization: Bearer {token}
Content-Type: application/json
```

**Request Body:**
```json
{
    "customer_name": "John Doe",
    "customer_email": "john@example.com",
    "items": [
        {
            "product_name": "Laptop",
            "quantity": 1,
            "price": 999.99
        },
        {
            "product_name": "Mouse",
            "quantity": 2,
            "price": 25.50
        }
    ]
}
```

**Success Response (201):**
```json
{
    "success": true,
    "message": "Order created successfully",
    "data": {
        "id": 1,
        "user_id": 1,
        "customer_name": "John Doe",
        "customer_email": "john@example.com",
        "status": "pending",
        "total": "1050.99",
        "items": [
            {
                "id": 1,
                "order_id": 1,
                "product_name": "Laptop",
                "quantity": 1,
                "price": "999.99"
            },
            {
                "id": 2,
                "order_id": 1,
                "product_name": "Mouse",
                "quantity": 2,
                "price": "25.50"
            }
        ]
    }
}
```

---

### List Orders

**Endpoint:** `GET /api/orders`

**Description:** Get all orders with optional status filter

**Headers:**
```
Authorization: Bearer {token}
```

**Query Parameters:**
- `status` (optional): Filter by status (`pending`, `confirmed`, `cancelled`)

**Example:** `GET /api/orders?status=confirmed`

**Success Response (200):**
```json
{
    "success": true,
    "data": {
        "data": [
            {
                "id": 1,
                "customer_name": "John Doe",
                "customer_email": "john@example.com",
                "status": "confirmed",
                "total": "1050.99"
            }
        ],
        "current_page": 1,
        "per_page": 15,
        "total": 1
    }
}
```

---

### Get Order

**Endpoint:** `GET /api/orders/{id}`

**Description:** Get a specific order by ID

**Headers:**
```
Authorization: Bearer {token}
```

**Success Response (200):**
```json
{
    "success": true,
    "data": {
        "id": 1,
        "customer_name": "John Doe",
        "customer_email": "john@example.com",
        "status": "confirmed",
        "total": "1050.99",
        "items": [...],
        "payments": [...]
    }
}
```

---

### Update Order

**Endpoint:** `PUT /api/orders/{id}`

**Description:** Update an order. Cannot update if order has payments.

**Headers:**
```
Authorization: Bearer {token}
Content-Type: application/json
```

**Request Body:**
```json
{
    "customer_name": "Jane Doe",
    "status": "confirmed"
}
```

**Success Response (200):**
```json
{
    "success": true,
    "message": "Order updated successfully",
    "data": {
        "id": 1,
        "customer_name": "Jane Doe",
        "status": "confirmed",
        ...
    }
}
```

**Error Response (422):**
```json
{
    "success": false,
    "message": "Cannot update order with associated payments"
}
```

---

### Delete Order

**Endpoint:** `DELETE /api/orders/{id}`

**Description:** Delete an order. Cannot delete if order has payments.

**Headers:**
```
Authorization: Bearer {token}
```

**Success Response (200):**
```json
{
    "success": true,
    "message": "Order deleted successfully"
}
```

**Error Response (422):**
```json
{
    "success": false,
    "message": "Cannot delete order with associated payments"
}
```

---

## Payment Endpoints

### Process Payment

**Endpoint:** `POST /api/payments/process`

**Description:** Process a payment for an order. Order must be in 'confirmed' status.

**Headers:**
```
Authorization: Bearer {token}
Content-Type: application/json
```

**Request Body:**
```json
{
    "order_id": 1,
    "payment_method": "credit_card"
}
```

**Payment Methods:**
- `credit_card`
- `paypal`

**Success Response (201):**
```json
{
    "success": true,
    "message": "Payment processed successfully",
    "data": {
        "id": 1,
        "payment_id": "PAY-ABC123XYZ",
        "order_id": 1,
        "status": "successful",
        "payment_method": "credit_card",
        "amount": "1050.99",
        "gateway_response": {
            "success": true,
            "transaction_id": "CC-123456",
            "message": "Payment processed successfully via Credit Card",
            "gateway": "credit_card"
        }
    }
}
```

**Error Response (422):**
```json
{
    "success": false,
    "message": "Payments can only be processed for orders in confirmed status."
}
```

---

### List Payments

**Endpoint:** `GET /api/payments`

**Description:** Get all payments with optional order_id filter

**Headers:**
```
Authorization: Bearer {token}
```

**Query Parameters:**
- `order_id` (optional): Filter payments by order ID

**Example:** `GET /api/payments?order_id=1`

**Success Response (200):**
```json
{
    "success": true,
    "data": {
        "data": [
            {
                "id": 1,
                "payment_id": "PAY-ABC123XYZ",
                "order_id": 1,
                "status": "successful",
                "payment_method": "credit_card",
                "amount": "1050.99"
            }
        ],
        "current_page": 1,
        "per_page": 15,
        "total": 1
    }
}
```

---

### Get Payment

**Endpoint:** `GET /api/payments/{id}`

**Description:** Get a specific payment by ID

**Headers:**
```
Authorization: Bearer {token}
```

**Success Response (200):**
```json
{
    "success": true,
    "data": {
        "id": 1,
        "payment_id": "PAY-ABC123XYZ",
        "order_id": 1,
        "status": "successful",
        "payment_method": "credit_card",
        "amount": "1050.99",
        "gateway_response": {...},
        "order": {...}
    }
}
```

---

## Error Responses

### 401 Unauthorized
```json
{
    "success": false,
    "message": "Unauthenticated."
}
```

### 404 Not Found
```json
{
    "success": false,
    "message": "Resource not found"
}
```

### 422 Validation Error
```json
{
    "success": false,
    "message": "Validation errors",
    "errors": {
        "field_name": ["Error message 1", "Error message 2"]
    }
}
```

### 500 Server Error
```json
{
    "success": false,
    "message": "Internal server error"
}
```

---

## Status Codes

- `200` - Success
- `201` - Created
- `401` - Unauthorized
- `404` - Not Found
- `422` - Validation Error
- `500` - Server Error

