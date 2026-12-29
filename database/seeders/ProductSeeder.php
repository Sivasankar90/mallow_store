<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            ['name' => 'Colgate Toothpaste', 'code' => 'PRD-CLG-001', 'price' => 50.00, 'tax_percentage' => 8.00, 'stock_quantity' => 85],
            ['name' => 'Parle-G Biscuit', 'code' => 'PRD-PRG-002', 'price' => 10.00, 'tax_percentage' => 8.00, 'stock_quantity' => 150],
            ['name' => 'Bread', 'code' => 'PRD-BRD-003', 'price' => 45.00, 'tax_percentage' => 0.00, 'stock_quantity' => 4],
            ['name' => 'Milk 1L', 'code' => 'PRD-MLK-004', 'price' => 62.00, 'tax_percentage' => 0.00, 'stock_quantity' => 9],
            ['name' => 'Eggs (12)', 'code' => 'PRD-EGG-005', 'price' => 84.00, 'tax_percentage' => 0.00, 'stock_quantity' => 2],
            ['name' => 'Basmati Rice 5kg', 'code' => 'PRD-RIC-006', 'price' => 420.00, 'tax_percentage' => 5.00, 'stock_quantity' => 42],
            ['name' => 'Sunflower Oil 1L', 'code' => 'PRD-OIL-007', 'price' => 145.00, 'tax_percentage' => 5.00, 'stock_quantity' => 60],
            ['name' => 'Tata Salt 1kg', 'code' => 'PRD-SLT-008', 'price' => 28.00, 'tax_percentage' => 0.00, 'stock_quantity' => 120],
            ['name' => 'Sugar 1kg', 'code' => 'PRD-SGR-009', 'price' => 48.00, 'tax_percentage' => 5.00, 'stock_quantity' => 75],
            ['name' => 'Aashirvaad Atta 5kg', 'code' => 'PRD-ATA-010', 'price' => 265.00, 'tax_percentage' => 5.00, 'stock_quantity' => 30],
            ['name' => 'Maggi Noodles (4 Pack)', 'code' => 'PRD-MGI-011', 'price' => 56.00, 'tax_percentage' => 12.00, 'stock_quantity' => 95],
            ['name' => 'Bru Instant Coffee 100g', 'code' => 'PRD-COF-012', 'price' => 195.00, 'tax_percentage' => 18.00, 'stock_quantity' => 24],
            ['name' => 'Red Label Tea 500g', 'code' => 'PRD-TEA-013', 'price' => 240.00, 'tax_percentage' => 5.00, 'stock_quantity' => 36],
            ['name' => 'Dettol Soap (Pack of 4)', 'code' => 'PRD-DTL-014', 'price' => 160.00, 'tax_percentage' => 18.00, 'stock_quantity' => 50],
            ['name' => 'Dove Shampoo 340ml', 'code' => 'PRD-DOV-015', 'price' => 310.00, 'tax_percentage' => 18.00, 'stock_quantity' => 6],
            ['name' => 'Surf Excel Liquid 1L', 'code' => 'PRD-SRF-016', 'price' => 225.00, 'tax_percentage' => 18.00, 'stock_quantity' => 38],
            ['name' => 'Toor Dal 1kg', 'code' => 'PRD-DAL-017', 'price' => 155.00, 'tax_percentage' => 5.00, 'stock_quantity' => 55],
            ['name' => 'Butter 500g', 'code' => 'PRD-BTR-018', 'price' => 285.00, 'tax_percentage' => 12.00, 'stock_quantity' => 7],
            ['name' => 'Paneer 200g', 'code' => 'PRD-PNR-019', 'price' => 95.00, 'tax_percentage' => 5.00, 'stock_quantity' => 18],
            ['name' => 'Mineral Water 1L', 'code' => 'PRD-WTR-020', 'price' => 20.00, 'tax_percentage' => 18.00, 'stock_quantity' => 200],
            ['name' => 'Orange Juice 1L', 'code' => 'PRD-JCE-021', 'price' => 115.00, 'tax_percentage' => 12.00, 'stock_quantity' => 32],
            ['name' => 'Dark Chocolate Bar', 'code' => 'PRD-CHC-022', 'price' => 130.00, 'tax_percentage' => 18.00, 'stock_quantity' => 44],
            ['name' => 'Almonds 250g', 'code' => 'PRD-ALM-023', 'price' => 275.00, 'tax_percentage' => 12.00, 'stock_quantity' => 14],
            ['name' => 'Kitchen Tissue Roll', 'code' => 'PRD-TSU-024', 'price' => 70.00, 'tax_percentage' => 12.00, 'stock_quantity' => 5],
        ];

        $now = now();
        $rows = array_map(fn (array $item) => [
            'name' => $item['name'],
            'code' => $item['code'],
            'price' => $item['price'],
            'tax_percentage' => $item['tax_percentage'],
            'stock_quantity' => $item['stock_quantity'],
            'created_at' => $now,
            'updated_at' => $now,
        ], $products);

        Product::upsert(
            $rows,
            ['code'],
            ['name', 'price', 'tax_percentage', 'stock_quantity', 'updated_at']
        );
    }
}
