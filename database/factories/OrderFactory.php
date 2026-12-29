<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    protected $model = Order::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $subtotal = $this->faker->randomFloat(2, 50, 2000);
        $taxTotal = round($subtotal * 0.08, 2);
        $grandTotal = round($subtotal + $taxTotal, 2);

        return [
            'order_number' => 'INV-' . now()->format('Ymd') . '-' . strtoupper(Str::random(8)),
            'idempotency_key' => null,
            'customer_id' => Customer::factory(),
            'subtotal' => $subtotal,
            'tax_total' => $taxTotal,
            'grand_total' => $grandTotal,
            'amount_paid' => ceil($grandTotal / 10) * 10,
            'change_due' => round((ceil($grandTotal / 10) * 10) - $grandTotal, 2),
            'status' => 'confirmed',
            'counter_name' => $this->faker->randomElement(config('store.counters', ['Counter 1'])),
            'confirmation_sent_at' => now(),
        ];
    }
}
