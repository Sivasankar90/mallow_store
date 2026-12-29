<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_number' => $this->order_number,
            'idempotency_key' => $this->idempotency_key,
            'customer_id' => $this->customer_id,
            'customer' => new CustomerResource($this->whenLoaded('customer')),
            'subtotal' => round((float) $this->subtotal, 2),
            'tax_total' => round((float) $this->tax_total, 2),
            'grand_total' => round((float) $this->grand_total, 2),
            'amount_paid' => $this->amount_paid !== null ? round((float) $this->amount_paid, 2) : null,
            'change_due' => $this->change_due !== null ? round((float) $this->change_due, 2) : null,
            'status' => $this->status,
            'counter_name' => $this->counter_name,
            'confirmation_sent_at' => $this->confirmation_sent_at?->toIso8601String(),
            'invoice_url' => url("/orders/{$this->id}/invoice"),
            'items' => OrderItemResource::collection($this->whenLoaded('items')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
