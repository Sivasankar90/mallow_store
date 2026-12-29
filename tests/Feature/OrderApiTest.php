<?php

namespace Tests\Feature;

use App\Jobs\SendOrderConfirmationJob;
use App\Mail\OrderConfirmationMail;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class OrderApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_multi_product_order_deducts_stock_and_queues_confirmation(): void
    {
        Queue::fake();

        $colgate = Product::factory()->create([
            'name' => 'Colgate Toothpaste',
            'code' => 'PRD-CLG-001',
            'price' => 50.00,
            'tax_percentage' => 8.00,
            'stock_quantity' => 20,
        ]);
        $parleG = Product::factory()->create([
            'name' => 'Parle-G Biscuit',
            'code' => 'PRD-PRG-002',
            'price' => 10.00,
            'tax_percentage' => 8.00,
            'stock_quantity' => 50,
        ]);

        $response = $this->postJson('/api/orders', [
            'customer_email' => 'thomas@example.com',
            'customer_name' => 'Thomas Anderson',
            'counter_name' => 'Counter 1',
            'amount_paid' => 200.00,
            'idempotency_key' => 'order-test-uuid-001',
            'items' => [
                ['product_id' => $colgate->id, 'quantity' => 2],
                ['product_id' => $parleG->id, 'quantity' => 5],
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('idempotent_replay', false)
            ->assertJsonPath('data.order.subtotal', 150)
            ->assertJsonPath('data.order.tax_total', 12)
            ->assertJsonPath('data.order.grand_total', 162)
            ->assertJsonPath('data.order.amount_paid', 200)
            ->assertJsonPath('data.order.change_due', 38)
            ->assertJsonPath('data.change_breakdown.formatted', '1×20 + 1×10 + 1×5 + 1×2 + 1×1')
            ->assertJsonPath("data.updated_stocks.{$colgate->id}", 18)
            ->assertJsonPath("data.updated_stocks.{$parleG->id}", 45);

        $this->assertDatabaseHas('customers', ['email' => 'thomas@example.com', 'name' => 'Thomas Anderson']);
        $this->assertDatabaseHas('products', ['id' => $colgate->id, 'stock_quantity' => 18]);
        $this->assertDatabaseHas('products', ['id' => $parleG->id, 'stock_quantity' => 45]);
        $this->assertDatabaseCount('order_items', 2);

        Queue::assertPushed(SendOrderConfirmationJob::class, 1);
    }

    public function test_it_rejects_insufficient_stock_and_rolls_back_entire_transaction(): void
    {
        Queue::fake();

        $inStock = Product::factory()->create(['name' => 'In Stock Item', 'stock_quantity' => 15, 'price' => 100]);
        $lowStock = Product::factory()->create(['name' => 'Low Stock Bread', 'stock_quantity' => 2, 'price' => 40]);

        $response = $this->postJson('/api/orders', [
            'customer_email' => 'rollback@example.com',
            'customer_name' => 'Rollback User',
            'items' => [
                ['product_id' => $inStock->id, 'quantity' => 3],
                ['product_id' => $lowStock->id, 'quantity' => 5],
            ],
        ]);

        $response->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath('shortages.0.product_id', $lowStock->id)
            ->assertJsonPath('shortages.0.requested', 5)
            ->assertJsonPath('shortages.0.available', 2);

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertDatabaseMissing('customers', ['email' => 'rollback@example.com']);
        $this->assertDatabaseHas('products', ['id' => $inStock->id, 'stock_quantity' => 15]);
        $this->assertDatabaseHas('products', ['id' => $lowStock->id, 'stock_quantity' => 2]);

        Queue::assertNothingPushed();
    }

    public function test_it_prevents_duplicate_order_submissions_using_idempotency_key(): void
    {
        Queue::fake();

        $product = Product::factory()->create(['price' => 50, 'tax_percentage' => 10, 'stock_quantity' => 10]);

        $payload = [
            'customer_email' => 'dup@example.com',
            'customer_name' => 'Duplicate Tester',
            'idempotency_key' => 'same-key-12345',
            'items' => [
                ['product_id' => $product->id, 'quantity' => 3],
            ],
        ];

        $first = $this->postJson('/api/orders', $payload)->assertCreated();
        $second = $this->postJson('/api/orders', $payload)->assertOk();

        $this->assertTrue($second->json('idempotent_replay'));
        $this->assertSame($first->json('data.order.id'), $second->json('data.order.id'));

        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock_quantity' => 7]);
        Queue::assertPushed(SendOrderConfirmationJob::class, 1);
    }

    public function test_concurrent_counters_cannot_oversell_shared_stock(): void
    {
        Queue::fake();

        $product = Product::factory()->create(['name' => 'Eggs (12)', 'price' => 80, 'tax_percentage' => 0, 'stock_quantity' => 5]);
        $service = app(OrderService::class);

        $order1 = $service->createOrder([
            'customer_email' => 'counter1@example.com',
            'customer_name' => 'Buyer One',
            'counter_name' => 'Counter 1',
            'items' => [['product_id' => $product->id, 'quantity' => 3]],
        ]);
        $this->assertFalse($order1['idempotent_replay']);

        $this->postJson('/api/orders', [
            'customer_email' => 'counter2@example.com',
            'customer_name' => 'Buyer Two',
            'counter_name' => 'Counter 2',
            'items' => [['product_id' => $product->id, 'quantity' => 3]],
        ])->assertUnprocessable()
            ->assertJsonPath('shortages.0.available', 2);

        $this->expectException(\App\Exceptions\InsufficientStockException::class);
        try {
            $service->createOrder([
                'customer_email' => 'counter3@example.com',
                'customer_name' => 'Buyer Three',
                'items' => [
                    ['product_id' => $product->id, 'quantity' => 2],
                    ['product_id' => $product->id, 'quantity' => 1], 
                ],
            ]);
        } finally {
            $this->assertSame(2, $product->fresh()->stock_quantity);
            $this->assertDatabaseCount('orders', 1);
        }
    }

    public function test_queued_confirmation_job_sends_email_and_marks_order_sent(): void
    {
        Mail::fake();

        $product = Product::factory()->create(['price' => 100, 'tax_percentage' => 5, 'stock_quantity' => 10]);

        $response = $this->postJson('/api/orders', [
            'customer_email' => 'mailer@example.com',
            'customer_name' => 'Mailer User',
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
        ])->assertCreated();

        $orderId = $response->json('data.order.id');

        Mail::assertSent(OrderConfirmationMail::class, function (OrderConfirmationMail $mail) {
            return $mail->hasTo('mailer@example.com');
        });

        $order = Order::findOrFail($orderId);
        $this->assertNotNull($order->confirmation_sent_at);
    }

    public function test_it_fetches_customer_lookup_and_order_history_without_n_plus_one(): void
    {
        $customer = Customer::factory()->create(['name' => 'Thomas', 'email' => 'thomas@example.com']);
        $p1 = Product::factory()->create(['price' => 50, 'tax_percentage' => 0, 'stock_quantity' => 100]);
        $p2 = Product::factory()->create(['price' => 25, 'tax_percentage' => 0, 'stock_quantity' => 100]);

        for ($i = 0; $i < 4; $i++) {
            $this->postJson('/api/orders', [
                'customer_email' => $customer->email,
                'items' => [
                    ['product_id' => $p1->id, 'quantity' => 1],
                    ['product_id' => $p2->id, 'quantity' => 2],
                ],
            ])->assertCreated();
        }

        $this->getJson('/api/customers/lookup?email=thomas@example.com')
            ->assertOk()
            ->assertJsonPath('found', true)
            ->assertJsonPath('data.name', 'Thomas')
            ->assertJsonPath('data.orders_count', 4);

        DB::enableQueryLog();
        $history = $this->getJson('/api/customers/orders?email=thomas@example.com');
        $queryCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        $history->assertOk()
            ->assertJsonPath('meta.total', 4)
            ->assertJsonCount(4, 'data.orders')
            ->assertJsonCount(2, 'data.orders.0.items');

        $this->assertLessThanOrEqual(5, $queryCount, "Expected <= 5 queries for eager-loaded history, got {$queryCount}");

        $this->getJson('/api/customers/thomas@example.com/orders')
            ->assertOk()
            ->assertJsonPath('meta.total', 4);

        $this->getJson('/api/customers/orders?email=missing@example.com')
            ->assertNotFound();
    }

    public function test_it_validates_insufficient_cash_tendered_and_rolls_back(): void
    {
        $product = Product::factory()->create(['price' => 100, 'tax_percentage' => 10, 'stock_quantity' => 10]);

        $this->postJson('/api/orders', [
            'customer_email' => 'cash@example.com',
            'customer_name' => 'Cash User',
            'amount_paid' => 50, 
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertUnprocessable()->assertJsonValidationErrors(['amount_paid']);

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(10, $product->fresh()->stock_quantity);
    }

    public function test_web_pages_and_invoice_view_render_successfully(): void
    {
        $product = Product::factory()->create(['price' => 75, 'tax_percentage' => 8, 'stock_quantity' => 20]);
        $orderRes = $this->postJson('/api/orders', [
            'customer_email' => 'web@example.com',
            'customer_name' => 'Web Buyer',
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
        ])->assertCreated();

        $orderId = $orderRes->json('data.order.id');

        $this->get('/')->assertOk()->assertSee('Store Billing');
        $this->get('/products')->assertOk()->assertSee('Product Inventory');
        $this->get('/customers')->assertOk()->assertSee('Customers');
        $this->get('/orders')->assertOk()->assertSee('Order History');
        $this->get("/orders/{$orderId}/invoice")->assertOk()->assertSee($orderRes->json('data.order.order_number'));
    }
}
