<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Database\Seeder;

class OrderSeeder extends Seeder
{
    public function run(): void
    {
        $thomas = Customer::where('email', 'thomas@example.com')->first();
        $priya = Customer::where('email', 'priya.sharma@example.com')->first();
        $products = Product::whereIn('code', [
            'PRD-CLG-001',
            'PRD-PRG-002',
            'PRD-RIC-006',
            'PRD-OIL-007',
            'PRD-TEA-013',
        ])->get()->keyBy('code');

        if (! $thomas || ! $priya || $products->count() < 5) {
            return;
        }

        $definitions = [
            [
                'idempotency_key' => 'seed-order-001',
                'order_number' => 'INV-SEED-0001',
                'customer' => $thomas,
                'counter_name' => 'Counter 1',
                'amount_paid' => 200.00,
                'created_at' => now()->subDays(2)->setTime(11, 20),
                'lines' => [
                    ['code' => 'PRD-CLG-001', 'quantity' => 2],
                    ['code' => 'PRD-PRG-002', 'quantity' => 5],
                ],
            ],
            [
                'idempotency_key' => 'seed-order-002',
                'order_number' => 'INV-SEED-0002',
                'customer' => $priya,
                'counter_name' => 'Counter 2',
                'amount_paid' => 800.00,
                'created_at' => now()->subDay()->setTime(16, 45),
                'lines' => [
                    ['code' => 'PRD-RIC-006', 'quantity' => 1],
                    ['code' => 'PRD-OIL-007', 'quantity' => 2],
                ],
            ],
            [
                'idempotency_key' => 'seed-order-003',
                'order_number' => 'INV-SEED-0003',
                'customer' => $thomas,
                'counter_name' => 'Counter 1',
                'amount_paid' => 300.00,
                'created_at' => now()->subHours(5),
                'lines' => [
                    ['code' => 'PRD-TEA-013', 'quantity' => 1],
                ],
            ],
        ];

        foreach ($definitions as $def) {
            if (Order::where('idempotency_key', $def['idempotency_key'])->exists()) {
                continue;
            }

            $subtotal = 0.0;
            $taxTotal = 0.0;
            $itemRows = [];
            $now = $def['created_at'];

            foreach ($def['lines'] as $line) {
                $product = $products[$line['code']];
                $unitPrice = (float) $product->price;
                $taxPct = (float) $product->tax_percentage;
                $lineSubtotal = round($unitPrice * $line['quantity'], 2);
                $lineTax = round($lineSubtotal * ($taxPct / 100), 2);
                $lineTotal = round($lineSubtotal + $lineTax, 2);

                $subtotal += $lineSubtotal;
                $taxTotal += $lineTax;

                $itemRows[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'product_code' => $product->code,
                    'quantity' => $line['quantity'],
                    'unit_price' => $unitPrice,
                    'tax_percentage' => $taxPct,
                    'subtotal' => $lineSubtotal,
                    'tax_amount' => $lineTax,
                    'line_total' => $lineTotal,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            $grandTotal = round($subtotal + $taxTotal, 2);
            $amountPaid = max($def['amount_paid'], $grandTotal);
            $changeDue = round($amountPaid - $grandTotal, 2);

            $order = new Order([
                'order_number' => $def['order_number'],
                'idempotency_key' => $def['idempotency_key'],
                'customer_id' => $def['customer']->id,
                'subtotal' => round($subtotal, 2),
                'tax_total' => round($taxTotal, 2),
                'grand_total' => $grandTotal,
                'amount_paid' => $amountPaid,
                'change_due' => $changeDue,
                'status' => 'confirmed',
                'counter_name' => $def['counter_name'],
                'confirmation_sent_at' => $now,
            ]);
            $order->timestamps = false;
            $order->created_at = $now;
            $order->updated_at = $now;
            $order->save();

            foreach ($itemRows as &$row) {
                $row['order_id'] = $order->id;
            }
            unset($row);

            OrderItem::insert($itemRows);
        }
    }
}
