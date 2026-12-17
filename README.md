# TeamPool

TeamPool is a Laravel application for managing financial contributions, distributing funds among team members using weighted allocations, and maintaining immutable allocation history.

## Technology Stack

- Laravel 11+
- PHP 8.2+
- MySQL for development
- SQLite for automated testing
- Vue 3
- Inertia.js
- Laravel Breeze
- Tailwind CSS
- Laravel database queues

## Installation

Clone the repository and navigate to the project directory.

```bash
composer install
npm install
```

Create a `.env` file from `.env.example` and generate the application key.

```bash
php artisan key:generate
```

Configure your MySQL database credentials in `.env`.

Configure the webhook secret and queue connection:

```env
WEBHOOK_SECRET=your_local_webhook_secret
QUEUE_CONNECTION=database
```

Run migrations and seed the demonstration data:

```bash
php artisan migrate --seed
npm run build
```

The demo seeder is intended for a clean database and should not be executed repeatedly.

Start the application:

```bash
php artisan serve
```

Start the queue worker in a separate terminal:

```bash
php artisan queue:work
```

Visit http://127.0.0.1:8000.

## Demo Credentials

| Role | Email | Password |
|---|---|---|
| Admin | admin@example.com | password |
| Contributor | contributor@example.com | password |

These credentials are intended for local demonstration only.

## Features

### Weighted Allocation Engine

Distributes integer monetary amounts using member weights and the largest remainder method.

- Exact allocation totals.
- Deterministic tie-breaking using member IDs.
- Equal distribution when all weights are zero.
- Validation against negative amounts and weights.

### Payment Webhooks

Processes payment success and refund events asynchronously.

- HMAC-SHA256 signature verification.
- Timing-safe signature comparison.
- Event idempotency using unique event IDs.
- Database transactions.
- Rate limiting.
- Refund-before-success handling.

### Immutable Allocation Runs

Allocation runs contain historical snapshots of member names, weights, allocated

## Endpoints

| Method | Endpoint | Access |
|---|---|---|
| POST | `/webhooks/payments` | Valid webhook signature |
| POST | `/pools/{pool}/allocations` | Admin |
| GET | `/pools/{pool}/allocations/current` | Admin |
| GET | `/pools/{pool}/allocations/history` | Admin |
| GET | `/contributions` | Authenticated user |

To correct an existing allocation run, send `supersedes_id` and `reason` in the allocation creation request.

## Testing

Run the automated test suite:

```bash
php artisan test
```

Tests use an in-memory SQLite database configured in `phpunit.xml`, keeping the development database isolated.

The test suite covers:

- Weighted allocation calculations and rounding.
- Webhook signature verification and input validation.
- Duplicate webhook events and out-of-order refunds.
- Allocation run immutability and correction history.
- Admin authentication and authorization.
- Contributor ownership and unauthorized access.
- Inertia page data minimization.

To verify the frontend build:

```bash
npm run build
```