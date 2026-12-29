<?php

namespace App\Jobs;

use App\Mail\OrderConfirmationMail;
use App\Models\Order;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendOrderConfirmationJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @var array<int, int>
     */
    public array $backoff = [10, 30, 60];

    public function __construct(public int $orderId)
    {
        $this->afterCommit();
    }

    public function handle(): void
    {
        $order = Order::query()
            ->with(['customer:id,name,email', 'items'])
            ->find($this->orderId);

        if (! $order || ! $order->customer) {
            Log::warning('Order confirmation skipped: order or customer missing.', [
                'order_id' => $this->orderId,
            ]);

            return;
        }

        Mail::to($order->customer->email)->send(new OrderConfirmationMail($order));

        $order->forceFill(['confirmation_sent_at' => now()])->save();

        Log::info('Order confirmation email sent.', [
            'order_id' => $order->id,
            'order_number' => $order->order_number,
            'customer_email' => $order->customer->email,
            'grand_total' => (float) $order->grand_total,
            'item_count' => $order->items->count(),
            'counter_name' => $order->counter_name,
        ]);
    }
}
