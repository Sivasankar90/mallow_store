<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_loads_products_catalog_dynamically(): void
    {
        $p1 = Product::factory()->create(['name' => 'Colgate Toothpaste', 'code' => 'PRD-CLG-001', 'price' => 50, 'tax_percentage' => 8, 'stock_quantity' => 40]);
        Product::factory()->create(['name' => 'Parle-G Biscuit', 'code' => 'PRD-PRG-002', 'price' => 10, 'tax_percentage' => 8, 'stock_quantity' => 100]);

        $response = $this->getJson('/api/products/catalog');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(2, 'data')
            ->assertJsonFragment([
                'id' => $p1->id,
                'name' => 'Colgate Toothpaste',
                'code' => 'PRD-CLG-001',
                'price' => 50,
                'tax_percentage' => 8,
                'stock_quantity' => 40,
            ]);
    }

    public function test_it_supports_paginated_search_and_low_stock_endpoint(): void
    {
        Product::factory()->create(['name' => 'Bread', 'code' => 'PRD-BRD-1', 'stock_quantity' => 4]);
        Product::factory()->create(['name' => 'Milk 1L', 'code' => 'PRD-MLK-1', 'stock_quantity' => 9]);
        Product::factory()->create(['name' => 'Rice 5kg', 'code' => 'PRD-RIC-1', 'stock_quantity' => 50]);

        config(['store.low_stock_threshold' => 10]);

        $this->getJson('/api/products/low-stock')
            ->assertOk()
            ->assertJsonPath('meta.threshold', 10)
            ->assertJsonPath('meta.count', 2)
            ->assertJsonPath('data.0.name', 'Bread')
            ->assertJsonPath('data.1.name', 'Milk 1L');

        $this->getJson('/api/products/low-stock?threshold=5')
            ->assertOk()
            ->assertJsonPath('meta.threshold', 5)
            ->assertJsonPath('meta.count', 1)
            ->assertJsonPath('data.0.name', 'Bread');

        $this->getJson('/api/products?search=Rice&per_page=10')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.code', 'PRD-RIC-1');
    }

    public function test_it_creates_updates_restocks_and_enforces_unique_code(): void
    {
        $create = $this->postJson('/api/products', [
            'name' => 'Green Tea',
            'code' => 'prd-tea-999',
            'price' => 120.50,
            'tax_percentage' => 5,
            'stock_quantity' => 8,
        ]);

        $create->assertCreated()
            ->assertJsonPath('data.code', 'PRD-TEA-999');

        $productId = $create->json('data.id');

        $this->postJson('/api/products', [
            'name' => 'Duplicate Tea',
            'code' => 'PRD-TEA-999',
            'price' => 99,
            'tax_percentage' => 5,
            'stock_quantity' => 10,
        ])->assertUnprocessable()->assertJsonValidationErrors(['code']);

        $this->putJson("/api/products/{$productId}", [
            'name' => 'Green Tea',
            'code' => 'PRD-TEA-999',
            'price' => 120.50,
            'tax_percentage' => 5,
            'stock_quantity' => 8,
        ])->assertOk()->assertJsonPath('message', 'No changes detected.');

        $this->getJson('/api/products/low-stock')
            ->assertJsonPath('meta.count', 1);

        $this->patchJson("/api/products/{$productId}/stock", [
            'adjustment' => 20,
        ])->assertOk()->assertJsonPath('data.stock_quantity', 28);

        $this->getJson('/api/products/low-stock')
            ->assertJsonPath('meta.count', 0);
    }
}
