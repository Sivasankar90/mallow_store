<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $threshold = (int) config('store.low_stock_threshold', 10);

        return [
            'id' => $this->id,
            'name' => $this->name,
            'code' => $this->code,
            'price' => round((float) $this->price, 2),
            'tax_percentage' => round((float) $this->tax_percentage, 2),
            'stock_quantity' => (int) $this->stock_quantity,
            'is_low_stock' => (int) $this->stock_quantity < $threshold,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
