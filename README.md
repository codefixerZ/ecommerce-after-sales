# E-Commerce After-Sales & Integration Platform

A production-grade Laravel 13 platform for order management, after-sales tracking, third-party integrations (ERP, Shopify, Stripe), and webhook delivery — built with domain-driven design, event-driven architecture, and a Filament 4 admin panel.

## Tech Stack

| Layer | Technology |
|---|---|
| Framework | Laravel 13.6 / PHP 8.3 |
| Admin Panel | Filament 4.11 |
| Auth (web) | Laravel Breeze (Blade) |
| Auth (API) | Laravel Sanctum |
| Database | MySQL 8 |
| Cache / Sessions | Redis 7 |
| Queue | Redis (multi-queue) + RabbitMQ 3.13 |
| Search | Elasticsearch 8.13 (MySQL fallback) |
| API Docs | L5-Swagger (OpenAPI 3) |
| Testing | Pest 3 |
| Containerisation | Docker Compose |

---

## Prerequisites

- Docker & Docker Compose
- **or** PHP 8.3, Composer 2, Node 22, MySQL 8, Redis 7

---

## Quick Start (Docker)

```bash
# 1. Clone and enter the project
git clone <repo-url> ecommerce && cd ecommerce

# 2. Copy environment file
cp .env.example .env

# 3. Build and start all services
docker compose up -d --build

# 4. Install PHP dependencies inside the container
docker compose exec app composer install

# 5. Generate application key
docker compose exec app php artisan key:generate

# 6. Run migrations and seed sample data
docker compose exec app php artisan migrate --seed

# 7. Install JS dependencies and build assets
docker compose exec app npm ci && npm run build

# 8. Create Elasticsearch index and bulk-index orders
docker compose exec app php artisan elasticsearch:setup --reindex

# 9. Generate Swagger documentation
docker compose exec app php artisan l5-swagger:generate
```

Services after startup:

| Service | URL |
|---|---|
| App (Nginx) | http://localhost:8080 |
| Admin Panel | http://localhost:8080/admin |
| API | http://localhost:8080/api/v1 |
| Swagger UI | http://localhost:8080/api/documentation |
| RabbitMQ Management | http://localhost:15672 (guest/guest) |
| Elasticsearch | http://localhost:9200 |

---

## Manual Setup (no Docker)

```bash
composer install
cp .env.example .env
php artisan key:generate

# Edit .env — set DB_*, REDIS_*, and integration secrets
php artisan migrate --seed

npm ci && npm run build

php artisan elasticsearch:setup --reindex
php artisan l5-swagger:generate

# Start queue worker (separate terminal)
php artisan queue:work redis --queue=high,default,low,webhooks,notifications,integrations

# Start scheduler (separate terminal)
php artisan schedule:work
```

---

## Default Credentials

| Role | Email | Password |
|---|---|---|
| Admin | admin@ecommerce.com | password |

---

## Architecture

### Domain Structure

```
app/
├── Domains/
│   ├── Orders/
│   │   ├── DTOs/          # Readonly value objects (CreateOrderDTO, UpdateOrderStatusDTO)
│   │   ├── Enums/         # OrderStatus, PaymentStatus, FulfillmentStatus
│   │   ├── Models/        # Order, Customer, OrderItem, OrderStatusHistory
│   │   └── Services/      # OrderService — single entry point for all order mutations
│   ├── Webhooks/
│   │   ├── Enums/         # DeliveryStatus
│   │   ├── Models/        # WebhookEndpoint, WebhookDelivery, FailedWebhookRetry
│   │   └── Services/      # WebhookDispatchService — signing, idempotency, retries
│   ├── Integrations/
│   │   ├── ERP/           # ErpService — Weclapp-style sync
│   │   ├── Shopify/       # ShopifyService — order import & fulfillment sync
│   │   ├── Stripe/        # StripeService — payment intents & webhook verification
│   │   └── Models/        # IntegrationLog — audit trail for every external call
│   └── Notifications/
│       └── Mail/          # OrderStatusChangedMail
├── Services/
│   └── Search/            # OrderSearchService — Elasticsearch with MySQL fallback
├── Events/                # OrderCreated, OrderStatusUpdated, WebhookDeliveryFailed
├── Listeners/             # Queued listeners — email, webhook dispatch, ERP sync
├── Jobs/                  # ProcessWebhookRetries, SyncOrderToErpJob, SyncShopifyOrderJob
├── Http/
│   ├── Controllers/Api/V1/
│   ├── Requests/Api/V1/
│   └── Resources/Api/V1/
├── Filament/
│   ├── Resources/         # OrderResource, WebhookEndpointResource, IntegrationLogResource
│   └── Widgets/           # OrderStatsWidget
└── Providers/
    ├── AppServiceProvider.php   # Rate limiter, Model Observer registration
    └── EventServiceProvider.php # Event → Listener bindings
```

### Event Flow

```
POST /api/v1/orders
    └─► OrderService::createOrder()
            ├─► DB transaction (order + items + status history)
            └─► OrderCreated event
                    └─► SyncOrderToErp listener  [queue: integrations]
                            └─► ErpService::syncOrder()

PATCH /api/v1/orders/{id}/status
    └─► OrderService::updateStatus()
            ├─► OrderStatus::canTransitionTo() validation
            ├─► Updates order + appends status history
            ├─► Cache::forget(order cache)
            └─► OrderStatusUpdated event
                    ├─► SendOrderStatusEmail listener  [queue: notifications]
                    └─► DispatchWebhookNotification listener  [queue: webhooks]
                            └─► WebhookDispatchService::dispatch()
                                    ├─► Idempotency check (SHA-256 key)
                                    ├─► HMAC-SHA256 signature header
                                    ├─► HTTP delivery with timeout
                                    └─► Exponential backoff on failure
                                            (60s → 5m → 30m → 2h → 8h)
```

### Webhook Lifecycle

1. Endpoint registered via `POST /api/v1/webhook-endpoints` with event subscriptions
2. On matching event, `WebhookDispatchService` generates an idempotency key and persists a `WebhookDelivery` record
3. HTTP POST is sent with headers:
   - `X-Webhook-Signature: sha256=<hmac>`
   - `X-Webhook-Event: order.status_updated`
   - `X-Idempotency-Key: <sha256>`
4. On failure the delivery is marked `failed` and `next_retry_at` is computed with exponential backoff
5. `webhooks:process-retries` command (scheduled every minute) re-queues eligible deliveries

### Order Status Machine

```
pending → processing → shipped → delivered
       ↓           ↓          ↓
    cancelled   cancelled  (terminal)
       ↓
    refunded (from any non-pending state)
```

### Queue Architecture

| Queue | Purpose |
|---|---|
| `high` | Critical system tasks |
| `default` | General jobs |
| `low` | Non-urgent background tasks |
| `webhooks` | Webhook dispatch & retries |
| `notifications` | Emails & push notifications |
| `integrations` | ERP / Shopify / Stripe sync |

---

## API Reference

### Base URL

```
http://localhost:8080/api/v1
```

Interactive docs available at `/api/documentation` (Swagger UI).

### Authentication

```
POST /api/v1/login
Authorization: Bearer <sanctum-token>
```

### Key Endpoints

| Method | Path | Description |
|---|---|---|
| `GET` | `/orders` | List orders (filterable, sortable, paginated) |
| `POST` | `/orders` | Create order with items |
| `GET` | `/orders/{id}` | Get order details |
| `PATCH` | `/orders/{id}/status` | Update order status |
| `GET` | `/search/orders?q=` | Full-text search (Elasticsearch) |
| `GET` | `/webhook-endpoints` | List webhook endpoints |
| `POST` | `/webhook-endpoints` | Register endpoint |
| `POST` | `/webhook-endpoints/{id}/retry` | Retry failed delivery |
| `POST` | `/integrations/erp/sync` | Trigger ERP sync |
| `GET` | `/integrations/logs` | Integration audit log |
| `POST` | `/stripe/webhook` | Stripe webhook receiver |

### Filtering Orders

```
GET /api/v1/orders?filter[status]=processing&filter[payment_status]=paid&sort=-created_at&page=2
```

---

## Admin Panel

Filament 4 admin panel at `/admin`:

- **Orders** — list, view, edit, inline status update action
- **Webhooks** — endpoint CRUD, delivery history
- **Integration Logs** — read-only audit log with 30s auto-poll
- **Dashboard** — order stats widget (total, today, pending payment, shipped, today's revenue)

---

## Running Tests

```bash
# All tests
php artisan test
# or
./vendor/bin/pest

# Specific suite
./vendor/bin/pest tests/Feature/Api/OrderTest.php
./vendor/bin/pest tests/Unit/OrderStatusTransitionTest.php

# With coverage
./vendor/bin/pest --coverage
```

Tests use an in-memory SQLite database (`:memory:`) and mock external HTTP calls — no running MySQL or Elasticsearch required.

---

## Artisan Commands

```bash
# Set up Elasticsearch index (--reindex bulk-indexes all orders)
php artisan elasticsearch:setup --reindex

# Process pending webhook retries
php artisan webhooks:process-retries

# Regenerate Swagger docs
php artisan l5-swagger:generate
```

---

## Docker Services

| Service | Image | Port |
|---|---|---|
| `app` | php:8.3-fpm (custom) | — |
| `nginx` | nginx:alpine | 8080 |
| `mysql` | mysql:8 | 3306 |
| `redis` | redis:7-alpine | 6379 |
| `rabbitmq` | rabbitmq:3.13-management | 5672 / 15672 |
| `elasticsearch` | elasticsearch:8.13.0 | 9200 |
| `queue_worker` | same as app | — |
| `scheduler` | same as app | — |

---

## Environment Variables

```env
# Database
DB_HOST=mysql
DB_DATABASE=ecommerce
DB_USERNAME=ecommerce
DB_PASSWORD=secret

# Queue
QUEUE_CONNECTION=redis

# Integrations
ERP_BASE_URL=https://api.weclapp.com/webapp/api/v1
ERP_API_KEY=your-key
SHOPIFY_STORE_URL=https://yourstore.myshopify.com
SHOPIFY_ACCESS_TOKEN=your-token
STRIPE_SECRET_KEY=sk_test_...
STRIPE_WEBHOOK_SECRET=whsec_...

# Elasticsearch
ELASTICSEARCH_HOST=elasticsearch
ELASTICSEARCH_PORT=9200

# Webhooks
WEBHOOK_SECRET=your-32-char-secret
```
