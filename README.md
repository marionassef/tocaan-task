# Tocaan Task API

A Laravel 13 API for managing orders and payments with JWT authentication, RESTful endpoints, resource-based responses, caching, idempotent payment processing, and an extensible payment gateway layer.

## Stack

- Laravel 13
- PHP 8.3+
- MySQL
- JWT-style token auth implemented in the app layer
- Laravel API Resources for response shaping
- Laravel cache for read responses and token revocation
- Idempotent payment processing with structured logging
- PHPUnit feature and unit tests

## Database

The app is configured to use:

```env
DB_CONNECTION=mysql
DB_HOST=127.1.1.0
DB_PORT=3306
DB_DATABASE=order_payment_api_db
DB_USERNAME=root
DB_PASSWORD=
```

Create the database if needed:

```bash
mysql -h 127.1.1.0 -P 3306 -u root -e "CREATE DATABASE IF NOT EXISTS order_payment_api_db;"
```

## Setup

1. Install dependencies.
2. Ensure `.env` exists.
3. Ensure `JWT_SECRET` is set.
4. Run migrations.
5. Start the app.

```bash
composer install
php artisan key:generate
php artisan migrate
php artisan serve
```

## API Base

All endpoints live under `/api/v1`.

## Authentication

- `POST /api/v1/auth/register`
- `POST /api/v1/auth/login`
- `POST /api/v1/auth/logout`
- `GET /api/v1/auth/me`

Send the token as:

```http
Authorization: Bearer <token>
```

## Orders

- `GET /api/v1/orders`
- `POST /api/v1/orders`
- `GET /api/v1/orders/{order}`
- `PUT /api/v1/orders/{order}`
- `DELETE /api/v1/orders/{order}`
- `GET /api/v1/orders/{order}/payments`

### Order rules

- Order totals are calculated on the server.
- Order list supports filtering by `status`.
- Orders cannot be deleted when payments already exist.
- Pagination is enabled on list endpoints.

## Payments

- `GET /api/v1/payments`
- `POST /api/v1/orders/{order}/payments`
- `GET /api/v1/orders/{order}/payments`

### Payment rules

- Payments can only be processed for `confirmed` orders.
- Payment requests are idempotent.
- Send `idempotency_key` when you need client-controlled deduplication.
- If `idempotency_key` is omitted, the API derives a stable fingerprint from the order and request payload.
- Payment results are stored with the gateway name, status, and transaction reference.
- Supported gateway examples: `credit_card`, `paypal`.

## Response Format

```json
{
  "status": "success",
  "message": "Order retrieved successfully.",
  "data": {},
  "errors": null,
  "meta": null
}
```

## Caching

- JWT revocation uses the cache store.
- Read endpoints cache paginated results and order details for a short TTL.
- Cache invalidation happens after order create/update/delete and after payment processing.
- Cache keys are centralized in `app/Support/Responses/ResponseCacheKeys.php`.
- Versioned cache domains keep filtered lists coherent after mutations.
- A bounded cleanup command is available for orphaned cache version keys:

```bash
php artisan cache:prune-response-version-keys
```

The cleanup command is safe to run periodically when the database cache store is in use.

## Extending Payment Gateways

1. Add a new gateway class under `app/Services/Payments/PaymentGateways`.
2. Implement `App\Contracts\PaymentGateway`.
3. Register the method in `config/payment-gateways.php`.
4. Add tests covering the new gateway behavior.

## Documentation

- Postman collection: `docs/postman/tocaan-task.postman_collection.json`
- Postman environment: `docs/postman/tocaan-task.postman_environment.json`
- The collection includes auth, orders, payments, cache-related flows, and an idempotency example.

## Testing

```bash
php artisan test
```

## Coverage

Run a coverage report with Xdebug:

```bash
php artisan test --coverage
```
