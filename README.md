# Product and Order Services

Symfony 6.4 demo project with two service runtimes: Product Service and Order Service.

The code is kept in one repository for review convenience, but services run as separate Docker containers with separate HTTP entrypoints, PostgreSQL databases, workers, migrations, and service-specific bundle configuration.

## Reviewer Overview

This first part describes what was implemented, where the solution intentionally differs from the assignment text, and which engineering trade-offs were made for a test task. Setup instructions, API details, and operational commands are below.

## Requirement Compliance

| Requirement from task | Status | Implementation |
| --- | --- | --- |
| Symfony 6.4 | Done | `composer.json` pins Symfony `6.4.*` packages |
| Product Service | Done | Product runtime on `:8081`, `ProductBundle`, `product_db` |
| Order Service | Done | Order runtime on `:8082`, `OrderBundle`, `order_db` |
| Product endpoints: create/list/show | Done | `POST/GET /api/v1/products`, `GET /api/v1/products/{id}` |
| Order endpoints: create/list/show | Done | `POST/GET /api/v1/orders`, `GET /api/v1/orders/{id}` |
| Product schema with UUID, name, price, quantity | Done | `products` table in Product DB |
| Order schema with order/customer/product/quantity | Done | `orders` and `order_items` in Order DB |
| Local product copy in Order Service | Done | `product_projections` table |
| RabbitMQ product details publishing | Done | `ProductUpsertedV1` via `product.events` |
| RabbitMQ consumption in Order Service | Done | `order-worker` consumes `product_events` and `stock_results` |
| Validate availability and update quantity | Done | Order validates projection; Product reserves stock transactionally |
| Shared bundle usage | Adapted | Shared DTOs, messages, HTTP helpers, outbox abstractions, messenger helpers |
| Shared mapped superclass for products | Intentionally not used | Product aggregate and Order projection are service-local models; see deviations below |

## Intentional Deviations

| Deviation | Reason |
| --- | --- |
| API paths are versioned as `/api/v1/...` instead of raw `/products` and `/orders` | Versioned API paths are easier to evolve and are common in service APIs |
| Product price is represented as decimal string, not float | Avoids money precision issues and matches Doctrine `decimal` behavior |
| Orders support multiple items, not only one `productId`/`quantityOrdered` pair | More realistic order model while still supporting the single-product case |
| Order status is asynchronous: `PENDING`, `CONFIRMED`, `REJECTED`, `CANCELLING`, `CANCELLED` | Stock reservation and compensation happen asynchronously through RabbitMQ |
| Local product copy is named `product_projections`, not `products` | Clarifies that Order Service stores a read model, not the Product aggregate |
| Product update and order cancellation endpoints are added | Product updates publish changed details; cancellation demonstrates stock compensation |
| No shared mapped superclass for product entities | Product aggregate and Order projection have different ownership and behavior; sharing an entity base class would couple service models |
| Monorepo with service-specific runtime containers instead of two physical repositories | Keeps the task easy to review while preserving separate runtimes, databases, migrations, workers, and configs |

## Implemented Patterns and Safeguards

| Decision | What it protects |
| --- | --- |
| Transactional outbox | Messages are stored in the same DB transaction as business changes |
| Cron outbox publisher | Outbox rows are eventually published even if reactive dispatch fails |
| Reactive dispatch after commit | Reduces local latency without becoming the delivery guarantee |
| Idempotency guard | Duplicate RabbitMQ deliveries are ignored through `processed_messages` |
| Service-local databases | Product and Order data ownership stays separated |
| Product projection in Order Service | Order Service can validate requests without synchronous calls to Product Service |
| Authoritative Product reservation | Stale Order projections cannot oversell Product stock |
| Atomic stock reservation SQL | `UPDATE products SET quantity = quantity - :requested WHERE quantity >= :requested` prevents overselling |
| DB check constraints | Product quantity and price cannot become negative |
| Sorted stock updates | Reduces deadlock risk when reserving or compensating multiple products |
| Symfony failed transport | Final failed messages are stored in `messenger_messages` for inspection/retry |
| Failed message logging | Final failures are logged through Symfony's default logger with receiver, message class, correlation id, and exception location |
| Correlation id middleware | HTTP requests and async messages can be tied together |
| Separate worker containers | HTTP traffic and async processing fail/scale independently |
| Separate outbox cron containers | Scheduled outbox publishing does not depend on HTTP workers |

## Engineering Decisions

Outbox is used because RabbitMQ publishing cannot participate in the same transaction as PostgreSQL writes. The database write and outbox insert commit together; publishing happens after commit and is retried by cron.

Reactive dispatch is deliberately best-effort. It improves responsiveness in local runs, but if it fails the cron publisher still delivers from outbox.

Order creation validates product availability against the Order Service projection for quick feedback, but Product Service performs the authoritative atomic stock reservation. This prevents the projection from becoming a source of truth.

Prices are strings at the API/message layer and `NUMERIC(10,2)` in PostgreSQL. This avoids float rounding issues for money-like values.

Workers and cron jobs are separate Docker services. This follows the one-process-per-container model and allows HTTP, consumers, and scheduled publishing to be restarted or scaled independently.

## Test Assignment Trade-offs

| Trade-off | Why acceptable here | Production direction |
| --- | --- | --- |
| Docker Compose instead of Kubernetes/ECS/Nomad | Simple to review and run locally | Use orchestrator deployments, health checks, autoscaling, CronJobs/scheduled tasks |
| Cron container for outbox publishing | Minimal and transparent | Use orchestrator scheduler or Symfony Scheduler with monitoring |
| No external observability stack | Keeps the task lightweight | Add structured JSON logs, metrics, tracing, dashboards, alerts |
| Local service `.env.local` files in repo | Speeds up reviewer setup | Use secrets manager and environment-specific config |
| Same repository for all bundles/services | Easier review and shared code navigation | Depending on team boundaries, split deployable services or keep monorepo with CI ownership rules |
| Manual DTO transformers | Explicit and dependency-light | Consider API Platform, request denormalizers, or generated OpenAPI contracts |
| No broker-level DLQ | Symfony owns all consumers and replay tooling | Add RabbitMQ DLX/DLQ only if infra-level dead-lettering is required |
| Limited retry policy | Avoids hiding bad messages for too long | Tune by message type and add alerting on failed transport growth |
| E2E tests reuse the dev Docker stack and reset dev data | Avoids a second E2E-only compose cluster for a test task | Run E2E against isolated ephemeral databases, queues, and service instances in CI |

## Test Coverage

- Unit tests cover order status rules, order entity behavior, and failed message logging context.
- Product integration tests cover HTTP validation, product operations, stock reservation/compensation, idempotent consumers, and outbox publishing.
- Order integration tests cover HTTP validation, order operations, product projection updates, stock result consumers, idempotency, and outbox publishing.
- E2E tests cover service health, the happy order lifecycle, synchronous projection validation, and stale projection rejection by authoritative Product stock.

## Requirements

Required locally:

- Docker with Docker Compose v2.
- Git.
- POSIX-compatible shell for helper scripts (`sh`, Bash, Zsh, Git Bash, or WSL).
- Internet access on the first run to pull Docker images and install Composer packages.
- Free ports: `8081`, `8082`, `5432`, `5433`, `5672`, `15672`.

PHP, Composer, PostgreSQL, RabbitMQ, Nginx, workers, cron, and PHP extensions are provided by Docker.

The manual smoke flow below also uses standard shell tools: `curl`, `sed`, `grep`, and `sleep`.

## Quick Start

From a fresh clone:

```sh
./bin/setup-project
```

If the executable bit is lost after downloading an archive, run:

```sh
sh ./bin/setup-project
```

For a fully clean reset with Docker volumes removed:

```sh
./bin/setup-project --fresh
```

The setup script builds images, installs Composer dependencies inside Docker, starts PostgreSQL/RabbitMQ, applies Product and Order migrations, warms no-debug runtime configuration, and starts HTTP services, workers, and outbox cron services.

URLs:

| Service | URL |
| --- | --- |
| Product API | `http://localhost:8081/api/v1` |
| Order API | `http://localhost:8082/api/v1` |
| RabbitMQ UI | `http://localhost:15672` |

RabbitMQ credentials: `rabbit_user` / `rabbit_pass`.

## API

Product Service:

| Method | Path | Description |
| --- | --- | --- |
| `GET` | `/api/v1/health` | Health check |
| `POST` | `/api/v1/products` | Create product and publish product update |
| `GET` | `/api/v1/products` | List products with cursor pagination |
| `GET` | `/api/v1/products/{id}` | Show product |
| `PUT` | `/api/v1/products/{id}` | Update product and publish product update |

Order Service:

| Method | Path | Description |
| --- | --- | --- |
| `GET` | `/api/v1/health` | Health check |
| `POST` | `/api/v1/orders` | Create order and request stock reservation |
| `GET` | `/api/v1/orders` | List orders with cursor pagination |
| `GET` | `/api/v1/orders/{id}` | Show order |
| `POST` | `/api/v1/orders/{id}/cancel` | Cancel confirmed order and request stock compensation |

## Manual Smoke Flow

After `./bin/setup-project`, this flow can be copied into a terminal to verify HTTP, RabbitMQ, workers, outbox publishing, reservation, cancellation, and compensation.

```sh
curl -sS http://localhost:8081/api/v1/health
curl -sS http://localhost:8082/api/v1/health
```

Create a product and remember its id:

```sh
PRODUCT_RESPONSE=$(curl -sS -X POST http://localhost:8081/api/v1/products \
  -H 'Content-Type: application/json' \
  -d '{"name":"Smoke Flow Widget","price":"12.99","quantity":5}')

PRODUCT_ID=$(printf '%s' "$PRODUCT_RESPONSE" | sed -n 's/.*"id":"\([^"]*\)".*/\1/p')
printf '%s\n' "$PRODUCT_RESPONSE"
printf 'PRODUCT_ID=%s\n' "$PRODUCT_ID"
```

Create an order. If the Order Service projection is not synced yet, the loop retries until the product update event is consumed:

```sh
until ORDER_RESPONSE=$(curl -sS -X POST http://localhost:8082/api/v1/orders \
    -H 'Content-Type: application/json' \
    -d "{\"customerName\":\"Smoke Alice\",\"items\":[{\"productId\":\"$PRODUCT_ID\",\"quantity\":2}]}") \
  && printf '%s' "$ORDER_RESPONSE" | grep -q '"orderId"'; do
  printf 'Waiting for product projection: %s\n' "$ORDER_RESPONSE"
  sleep 1
done

ORDER_ID=$(printf '%s' "$ORDER_RESPONSE" | sed -n 's/.*"orderId":"\([^"]*\)".*/\1/p')
printf '%s\n' "$ORDER_RESPONSE"
printf 'ORDER_ID=%s\n' "$ORDER_ID"
```

Wait for async stock reservation. Expected final order status: `CONFIRMED`.

```sh
until ORDER_RESPONSE=$(curl -sS "http://localhost:8082/api/v1/orders/$ORDER_ID") \
  && printf '%s' "$ORDER_RESPONSE" | grep -q '"status":"CONFIRMED"'; do
  printf 'Waiting for reservation: %s\n' "$ORDER_RESPONSE"
  sleep 1
done

printf '%s\n' "$ORDER_RESPONSE"
```

Check Product stock. Expected quantity: `3`.

```sh
curl -sS "http://localhost:8081/api/v1/products/$PRODUCT_ID"
```

Cancel the order and wait for async stock compensation. Expected final order status: `CANCELLED`.

```sh
curl -sS -X POST "http://localhost:8082/api/v1/orders/$ORDER_ID/cancel"

until ORDER_RESPONSE=$(curl -sS "http://localhost:8082/api/v1/orders/$ORDER_ID") \
  && printf '%s' "$ORDER_RESPONSE" | grep -q '"status":"CANCELLED"'; do
  printf 'Waiting for compensation: %s\n' "$ORDER_RESPONSE"
  sleep 1
done

printf '%s\n' "$ORDER_RESPONSE"
```

Check Product stock again. Expected quantity: `5`.

```sh
curl -sS "http://localhost:8081/api/v1/products/$PRODUCT_ID"
```

Negative check: requesting more than available stock should return `INSUFFICIENT_STOCK`.

```sh
curl -sS -X POST http://localhost:8082/api/v1/orders \
  -H 'Content-Type: application/json' \
  -d "{\"customerName\":\"Smoke Bob\",\"items\":[{\"productId\":\"$PRODUCT_ID\",\"quantity\":99}]}"
```

## Quick Verification

After setup:

```sh
docker compose ps
docker compose logs -f product-worker order-worker
```

For a full manual HTTP check, run the smoke flow above.

## Project Structure

```text
src/ProductBundle   Product HTTP API, product entity, stock reservation, product outbox
src/OrderBundle     Order HTTP API, order aggregate, product projection, order outbox
src/SharedBundle    Shared messages, DTOs, HTTP helpers, outbox abstractions, messenger helpers
src/ProductBundle/Migrations
src/OrderBundle/Migrations
docker              Runtime images, Nginx configs, worker/cron startup scripts
bin/setup-project   One-command project setup
bin/test            Test runner for unit, integration, and destructive E2E suites
```

Runtime services:

| Container | Role |
| --- | --- |
| `product-nginx`, `product-php` | Product HTTP API |
| `order-nginx`, `order-php` | Order HTTP API |
| `product-db`, `order-db` | Separate PostgreSQL databases |
| `rabbitmq` | RabbitMQ broker |
| `product-worker` | Consumes stock commands |
| `order-worker` | Consumes product events and stock results |
| `product-outbox-cron`, `order-outbox-cron` | Periodically publish outbox messages |

## Async Flow

```text
HTTP request
  -> DB transaction
  -> outbox row
  -> best-effort reactive dispatch after commit
  -> cron outbox publisher as delivery guarantee
  -> RabbitMQ
  -> Symfony Messenger worker
  -> idempotent consumer
  -> service-local DB update
```

Important message flows:

| Message | Direction | Purpose |
| --- | --- | --- |
| `ProductUpsertedV1` | Product -> Order | Update Order Service product projection |
| `ReserveStockRequestedV1` | Order -> Product | Reserve product stock |
| `StockReservedV1` | Product -> Order | Confirm order |
| `StockReservationFailedV1` | Product -> Order | Reject order |
| `CompensateStockRequestedV1` | Order -> Product | Return stock on cancellation |
| `StockCompensatedV1` | Product -> Order | Complete cancellation |

## DLQ and Failed Messages

RabbitMQ is the runtime broker for normal asynchronous delivery. Symfony Messenger failed transport is used as the primary DLQ mechanism:

```yaml
failed:
  dsn: 'doctrine://default?queue_name=failed'
```

Final failed messages are stored in each service database in `messenger_messages` with `queue_name = failed`.

Useful commands:

```sh
docker compose exec -T product-php php bin/console --no-debug messenger:failed:show
docker compose exec -T order-php php bin/console --no-debug messenger:failed:show
docker compose exec -T order-php php bin/console --no-debug messenger:failed:retry
```

Final failures are also logged by `FailedMessengerMessageLogger` through the default Symfony logger. In Docker this is visible in worker logs:

```sh
docker compose logs product-worker order-worker
```

Symfony failed transport was chosen over RabbitMQ dead-letter queues because the consumers, serializers, retry policy, replay commands, and failure context are owned by Symfony in this project. Broker-level DLQ would make more sense if multiple non-Symfony consumers shared the same broker or if replay was operated primarily from RabbitMQ tooling.

## Useful Commands

Setup:

```sh
./bin/setup-project
./bin/setup-project --fresh
./bin/setup-project --no-build
```

Tests:

```sh
./bin/test          # fast default: unit + product + order
./bin/test fast
./bin/test unit
./bin/test product
./bin/test order
./bin/test e2e      # destructive: resets product_db/order_db and RabbitMQ queues
./bin/test all      # fast suites + destructive E2E
```

The fast suites are safe for local development. Product and Order integration suites run against separate `product_test_db` and `order_test_db` databases in the same PostgreSQL containers. Messenger transports are overridden to `in-memory://` in `APP_ENV=test`.

E2E tests intentionally reuse the normal dev Docker stack: `product-nginx`, `order-nginx`, `product-worker`, `order-worker`, `product_db`, `order_db`, and the default RabbitMQ vhost. Before running, `./bin/test e2e` applies dev migrations, truncates Product and Order dev tables, and purges RabbitMQ queues.

This is a conscious test-task compromise. It keeps Docker Compose small and makes E2E validate the same local stack a reviewer starts with `./bin/setup-project`. In a real project, E2E would not destroy developer data: CI would run it against isolated ephemeral services, dedicated databases, dedicated queues/vhosts, or disposable compose project names.

Migrations:

```sh
docker compose exec -T product-php php bin/console doctrine:migrations:migrate --no-interaction
docker compose exec -T order-php php bin/console doctrine:migrations:migrate --no-interaction
```

Outbox:

```sh
docker compose exec -T product-php php bin/console --no-debug app:product:outbox:publish
docker compose exec -T order-php php bin/console --no-debug app:order:outbox:publish
```

Workers:

```sh
docker compose logs -f product-worker
docker compose logs -f order-worker
docker compose restart product-worker order-worker
```

Databases:

```sh
docker compose exec -T product-db psql -U product_user -d product_db
docker compose exec -T order-db psql -U order_user -d order_db
```

## Troubleshooting

If ports are already in use, stop the conflicting local services or edit `docker-compose.yml` port mappings.

If projections are not visible in Order Service yet, check `order-worker` logs and wait for `ProductUpsertedV1` consumption.

If orders stay `PENDING`, check `product-worker`, `order-worker`, and outbox cron logs.

If a message permanently fails, inspect the failed transport:

```sh
docker compose exec -T order-php php bin/console --no-debug messenger:failed:show
```

If setup behaves unexpectedly after local experiments, run:

```sh
./bin/setup-project --fresh
```
