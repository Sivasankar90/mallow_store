<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'product_id' => $this->product_id,
            'product_name' => $this->product_name,
            'product_code' => $this->product_code,
            'quantity' => (int) $this->quantity,
            'unit_price' => round((float) $this->unit_price, 2),
            'tax_percentage' => round((float) $this->tax_percentage, 2),
            'subtotal' => round((float) $this->subtotal, 2),
            'tax_amount' => round((float) $this->tax_amount, 2),
            'line_total' => round((float) $this->line_total, 2),
        ];
    }
}
