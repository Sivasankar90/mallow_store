<?php

namespace App\Services;

use App\Exceptions\InsufficientStockException;
use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProductService
{
    public const LOW_STOCK_CACHE_KEY_PREFIX = 'store.low_stock.';

    public function paginate(array $filters = []): LengthAwarePaginator
    {
        $perPage = (int) ($filters['per_page'] ?? config('store.default_per_page', 15));
        $perPage = max(1, min($perPage, (int) config('store.max_per_page', 100)));

        $allowedSorts = ['id', 'name', 'code', 'price', 'tax_percentage', 'stock_quantity', 'created_at'];
        $requestedSort = $filters['sort'] ?? 'name';
        $sort = in_array($requestedSort, $allowedSorts, true) ? $requestedSort : 'name';
        $direction = strtolower((string) ($filters['direction'] ?? 'asc')) === 'desc' ? 'desc' : 'asc';

        $query = Product::query()
            ->select(['id', 'name', 'code', 'price', 'tax_percentage', 'stock_quantity', 'created_at', 'updated_at'])
            ->search($filters['search'] ?? null);

        if (! empty($filters['low_stock'])) {
            $threshold = isset($filters['threshold']) && $filters['threshold'] !== ''
                ? (int) $filters['threshold']
                : (int) config('store.low_stock_threshold', 10);
            $query->where('stock_quantity', '<', $threshold);
        }

        return $query
            ->orderBy($sort, $direction)
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @return Collection<int, Product>
     */
    public function catalog(?string $search = null, ?int $limit = null): Collection
    {
        $maxLimit = (int) config('store.catalog_limit', 250);
        $limit = max(1, min($limit ?? $maxLimit, 500));

        return Product::query()
            ->select(['id', 'name', 'code', 'price', 'tax_percentage', 'stock_quantity'])
            ->search($search)
            ->orderBy('name')
            ->limit($limit)
            ->get();
    }

    /**
     * @return Collection<int, Product>
     */
    public function lowStock(?int $threshold = null): Collection
    {
        $threshold = $threshold ?? (int) config('store.low_stock_threshold', 10);
        $cacheKey = self::LOW_STOCK_CACHE_KEY_PREFIX.$threshold;

        return Cache::remember($cacheKey, now()->addSeconds(30), function () use ($threshold) {
            return Product::query()
                ->select(['id', 'name', 'code', 'price', 'tax_percentage', 'stock_quantity'])
                ->lowStock($threshold)
                ->get();
        });
    }

    public function create(array $data): Product
    {
        $data['code'] = strtoupper(trim($data['code']));
        $data['name'] = trim($data['name']);

        $product = Product::create($data);
        $this->forgetLowStockCache();

        return $product;
    }

    public function update(Product $product, array $data): Product
    {
        if (isset($data['code'])) {
            $data['code'] = strtoupper(trim($data['code']));
        }
        if (isset($data['name'])) {
            $data['name'] = trim($data['name']);
        }

        $product->fill($data);

        if ($product->isDirty()) {
            $stockChanged = $product->isDirty('stock_quantity');
            $product->save();

            if ($stockChanged) {
                $this->forgetLowStockCache();
            }
        }

        return $product;
    }

    public function adjustStock(Product $product, int $delta): Product
    {
        if ($delta === 0) {
            return $product;
        }

        $updated = DB::transaction(function () use ($product, $delta) {
            $locked = Product::query()->lockForUpdate()->findOrFail($product->id);

            if ($delta < 0 && $locked->stock_quantity < abs($delta)) {
                throw new InsufficientStockException(
                    "Insufficient stock for {$locked->name}. Available: {$locked->stock_quantity}.",
                    [[
                        'product_id' => $locked->id,
                        'product_name' => $locked->name,
                        'product_code' => $locked->code,
                        'requested' => abs($delta),
                        'available' => $locked->stock_quantity,
                    ]]
                );
            }

            if ($delta > 0) {
                DB::table('products')
                    ->where('id', $locked->id)
                    ->update([
                        'stock_quantity' => DB::raw('stock_quantity + '.(int) $delta),
                        'updated_at' => now(),
                    ]);
            } else {
                $affected = DB::table('products')
                    ->where('id', $locked->id)
                    ->where('stock_quantity', '>=', abs($delta))
                    ->update([
                        'stock_quantity' => DB::raw('stock_quantity - '.abs($delta)),
                        'updated_at' => now(),
                    ]);

                if ($affected === 0) {
                    throw new InsufficientStockException(
                        "Insufficient stock for {$locked->name}.",
                        [[
                            'product_id' => $locked->id,
                            'product_name' => $locked->name,
                            'product_code' => $locked->code,
                            'requested' => abs($delta),
                            'available' => $locked->stock_quantity,
                        ]]
                    );
                }
            }

            return $locked->fresh();
        }, 3);

        $this->forgetLowStockCache();

        return $updated;
    }

    public function delete(Product $product): void
    {
        if ($product->orderItems()->exists()) {
            throw ValidationException::withMessages([
                'product' => ['Cannot delete a product that appears in existing orders.'],
            ]);
        }

        $product->delete();
        $this->forgetLowStockCache();
    }

    public function forgetLowStockCache(?int $threshold = null): void
    {
        $defaultThreshold = (int) config('store.low_stock_threshold', 10);
        Cache::forget(self::LOW_STOCK_CACHE_KEY_PREFIX.$defaultThreshold);

        if ($threshold !== null && $threshold !== $defaultThreshold) {
            Cache::forget(self::LOW_STOCK_CACHE_KEY_PREFIX.$threshold);
        }
    }
}
