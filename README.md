# Mallow Store Billing & Inventory Management

A production-grade Laravel 12 Store Billing & Inventory Management application designed for fast multi-counter retail billing with AJAX dynamic tables, careful MySQL indexing, atomic bulk writes, concurrency protection, and queued order confirmation emails.

## Features

- **Responsive AJAX Billing Counter (`/`)** — Mobile, tablet, and desktop responsive UI built with jQuery and zero build step required.
  - Dynamic product rows (add/remove without page reload, `Alt+N` shortcut).
  - Real-time client-side unit price, tax %, subtotal, grand total, and **Indian cash denomination change breakdown** (e.g. `₹22.80 → 1×20 + 1×2 + 1×1`).
  - Auto-fills returning customer details by email lookup and links to customer order history.
  - Dynamic low-stock alerts sidebar synced directly inside the order creation response (no extra follow-up request).
  - Double-submit & duplicate order protection using UUID `Idempotency-Key`.
  - Itemized generated bill modal with printable / Save-as-PDF tax invoice (`/orders/{order}/invoice`).
- **Dynamic Product Management (`/products`)** — Full CRUD, search, sorting, low-stock filter, pagination, and atomic stock restock/adjustment modal.
- **Customer Directory (`/customers`)** — Full CRUD, aggregate order count & total spend (no N+1), and paginated customer order history modal.
- **Order History (`/orders`)** — Filterable paginated order list by customer email and date range with invoice view.
- **Queued Order Confirmation** — Dispatches `SendOrderConfirmationJob` strictly **after** transaction commit (`$this->afterCommit()`), sending `OrderConfirmationMail` (logged via `MAIL_MAILER=log` locally) and recording `orders.confirmation_sent_at`.

## Tech Stack

- **Backend:** PHP 8.2+, Laravel 12, MySQL 8 / MariaDB (SQLite `:memory:` for tests)
- **Frontend:** Blade, custom responsive CSS (`public/css/billing.css`), jQuery 3.7.1 AJAX modules (`public/js/*.js`)
- **Queue / Mail:** Database queue driver (`QUEUE_CONNECTION=database`), log mailer (`MAIL_MAILER=log`)
- **Testing:** PHPUnit 11

## Setup Instructions

```bash
# 1. Install dependencies
composer install

# 2. Configure environment (MySQL already configured in .env)
cp .env.example .env
php artisan key:generate

# 3. Run migrations & idempotent seeders
php artisan migrate --seed

# 4. Run the application
php artisan serve

# 5. (In another terminal) Run the queue worker for order confirmation emails
php artisan queue:work
```

### Environment Variables

| Key | Default | Purpose |
| --- | --- | --- |
| `LOW_STOCK_THRESHOLD` | `10` | Products with `stock_quantity < threshold` trigger low-stock alerts |
| `STORE_NAME` | `Mallow Store` | Displayed in header, invoices, and emails |
| `STORE_CURRENCY_SYMBOL` | `₹` | Currency symbol used across UI, invoices, and emails |
| `STORE_CURRENCY_CODE` | `INR` | Store currency code |
| `QUEUE_CONNECTION` | `database` | Queue driver for `SendOrderConfirmationJob` |
| `MAIL_MAILER` | `log` | Logs confirmation emails to `storage/logs/laravel.log` |

## API Endpoints

### Products
- `GET    /api/products` — Paginated product list (`search`, `low_stock`, `threshold`, `sort`, `direction`, `per_page`)
- `GET    /api/products/catalog` — Lightweight catalog for billing dropdowns (`search`, `limit`)
- `GET    /api/products/low-stock` — Products below configurable threshold (`?threshold=`)
- `GET    /api/products/{product}` — Single product details
- `POST   /api/products` — Create product
- `PUT    /api/products/{product}` — Update product (skips SQL UPDATE if unchanged)
- `PATCH  /api/products/{product}/stock` — Atomic stock adjustment (`{ "adjustment": 10 }`)
- `DELETE /api/products/{product}` — Delete product (blocked if referenced in orders)

### Customers
- `GET    /api/customers` — Paginated customers with `orders_count` and `total_spent`
- `GET    /api/customers/lookup?email=` — Fast unique-index email lookup for auto-fill
- `GET    /api/customers/orders?email=` — Customer order history (paginated, eager-loaded items)
- `GET    /api/customers/{email}/orders` — RESTful alias for customer order history
- `POST   /api/customers` — Create customer
- `PUT    /api/customers/{customer}` — Update customer (skips SQL UPDATE if unchanged)
- `DELETE /api/customers/{customer}` — Delete customer (blocked if customer has orders)

### Orders
- `GET    /api/orders` — Paginated order list (`email`, `date_from`, `date_to`, `status`, `per_page`)
- `GET    /api/orders/{order}` — Order detail with customer, items, and cash denomination breakdown
- `POST   /api/orders` — Create order atomically:

```json
{
  "customer_email": "thomas@example.com",
  "customer_name": "Thomas Anderson",
  "counter_name": "Counter 1",
  "amount_paid": 200,
  "idempotency_key": "550e8400-e29b-41d4-a716-446655440000",
  "items": [
    { "product_id": 1, "quantity": 2 },
    { "product_id": 2, "quantity": 5 }
  ]
}
```

## Database Schema & Indexing Audit

Indexes were chosen strictly for hot `WHERE`, `JOIN`, and `ORDER BY` queries without duplicating primary/unique/FK indexes:

| Table | Index | Type | Purpose |
| --- | --- | --- | --- |
| `products` | `PRIMARY (id)` | PK | Row identity & locked lookups |
| `products` | `products_code_unique (code)` | UNIQUE | SKU uniqueness & `const` lookup |
| `products` | `products_stock_quantity_idx (stock_quantity)` | INDEX | Low-stock alert query (`WHERE stock_quantity < ?`) |
| `customers` | `PRIMARY (id)` | PK | Row identity |
| `customers` | `customers_email_unique (email)` | UNIQUE | Email uniqueness & `const` auto-fill lookup |
| `orders` | `PRIMARY (id)` | PK | Row identity |
| `orders` | `orders_order_number_unique (order_number)` | UNIQUE | Invoice lookup |
| `orders` | `orders_idempotency_key_unique (idempotency_key)` | UNIQUE | Prevents duplicate order submissions |
| `orders` | `orders_customer_created_at_idx (customer_id, created_at)` | INDEX | Covers FK + customer history `ORDER BY created_at DESC` (no separate `customer_id` index!) |
| `orders` | `orders_created_at_idx (created_at)` | INDEX | Recent orders listing |
| `order_items` | `PRIMARY (id)` | PK | Row identity |
| `order_items` | `order_items_order_product_unique (order_id, product_id)` | UNIQUE | Prevents duplicate lines per order + covers `order_id` FK (no duplicate `order_id` index!) |
| `order_items` | `order_items_product_id_idx (product_id)` | INDEX | Covers `product_id` FK constraint checks & product sales queries |

### Performance & Concurrency Optimizations

1. **Canonical Lock Ordering (`SELECT ... FOR UPDATE`)** — Requested `product_id`s are consolidated and sorted ascending before locking in a single batch query, preventing deadlocks when multiple counters order overlapping items simultaneously.
2. **Single Atomic Bulk Stock `UPDATE`** — Uses one conditional `CASE WHEN ... AND stock_quantity >= ?` UPDATE query instead of N per-item UPDATE queries, asserting `affectedRows === count($items)`.
3. **Single Bulk `order_items` `INSERT`** — Uses `OrderItem::insert($rows)` instead of looping `create()`.
4. **Collision-Resistant Order Number** — Generated upfront (`INV-YYYYMMDD-XXXXXXXX`) to avoid a follow-up `UPDATE orders`.
5. **Dirty-Aware Writes** — Updates on products, customers, and existing customer names during checkout skip SQL `UPDATE` when no fields changed.
6. **Zero Extra Round-Trips** — `POST /api/orders` returns `updated_stocks` and refreshed `low_stock_products` directly in the response.
7. **Low-Stock Cache with Write Invalidation** — Cached for 30s and invalidated immediately on order commit, product create/update (stock change), restock, or delete.
8. **Post-Commit Queue Dispatch** — Confirmation email jobs never fire if a transaction rolls back.
9. **Eager Loading & Query Count Verification** — All history and order listing endpoints eager-load relationships; tested to stay at `<= 5` SQL queries regardless of order count.

### Verified MySQL `EXPLAIN` Results

Verified against live MySQL (`mallow_store`):
- `WHERE code = ?` on `products` → `type=const`, `key=products_code_unique`, `rows=1`
- `WHERE email = ?` on `customers` → `type=const`, `key=customers_email_unique`, `rows=1`
- `WHERE customer_id = ? ORDER BY created_at DESC LIMIT 15` on `orders` → `type=ref`, `key=orders_customer_created_at_idx`, no filesort
- `WHERE idempotency_key = ?` on `orders` → `type=const`, `key=orders_idempotency_key_unique`, `rows=1`
- `SHOW INDEX` confirmed zero duplicate single-column FK indexes on `orders` and `order_items`.

## Assumptions & Design Decisions

- **Line Totals & Tax:** Tax is calculated per line as `round(unit_price * quantity * tax_percentage / 100, 2)` and summed for `tax_total`; server always recomputes prices and taxes from the database and ignores any client-supplied totals.
- **Historical Snapshots:** `order_items` snapshots `product_name`, `product_code`, `unit_price`, and `tax_percentage` so later catalog edits never alter past invoices.
- **Low-Stock Threshold:** Strictly `< LOW_STOCK_THRESHOLD` (e.g., threshold `10` flags items with `0..9` units left).
- **Cash Rounding for Denomination Breakdown:** Fractional paise `>= 0.50` round up to the nearest rupee (`PHP_ROUND_HALF_UP`), matching retail cash-drawer behavior (e.g. `₹22.80 → 1×20 + 1×2 + 1×1`).
- **Printable PDF Invoice:** Implemented via a clean print-ready Blade invoice view (`/orders/{order}/invoice`) using browser Print / Save as PDF, avoiding unnecessary heavy PDF binary dependencies.

## Running Tests

```bash
php artisan test
```

Feature & unit tests cover:
- Dynamic product catalog, search, pagination, CRUD, dirty-update skipping, duplicate SKU rejection
- Multi-product order creation, server-side tax computation, and cash denomination breakdown
- Stock deduction & configurable low-stock API with cache invalidation
- Insufficient stock validation & full DB transaction rollback
- Duplicate submission prevention (`Idempotency-Key`)
- Concurrent counter stock protection & duplicate product consolidation
- Queued confirmation email job execution & `confirmation_sent_at` tracking
- Customer email lookup & order history with eager-loading query count assertion (no N+1)
- Web page & invoice rendering

## Submission Reminder

Per the assignment brief, before submitting:
1. Create a `/prompts` folder containing the exact prompts you typed, in order.
2. Record a 5–10 minute narrated walkthrough demonstrating the live app.
