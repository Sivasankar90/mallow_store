<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_updates_and_enforces_unique_email(): void
    {
        $create = $this->postJson('/api/customers', [
            'name' => 'Priya Sharma',
            'email' => 'PRIYA@Example.com',
        ]);

        $create->assertCreated()
            ->assertJsonPath('data.email', 'priya@example.com');

        $customerId = $create->json('data.id');

        $this->postJson('/api/customers', [
            'name' => 'Another Priya',
            'email' => 'priya@example.com',
        ])->assertUnprocessable()->assertJsonValidationErrors(['email']);

        $this->putJson("/api/customers/{$customerId}", [
            'name' => 'Priya Sharma',
            'email' => 'priya@example.com',
        ])->assertOk()->assertJsonPath('message', 'No changes detected.');
    }

    public function test_it_prevents_deleting_customer_with_orders(): void
    {
        $customer = Customer::factory()->create(['email' => 'keep@example.com']);
        $product = Product::factory()->create(['stock_quantity' => 10, 'price' => 50]);

        $this->postJson('/api/orders', [
            'customer_email' => $customer->email,
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertCreated();

        $this->deleteJson("/api/customers/{$customer->id}")
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['customer']);
    }
}
