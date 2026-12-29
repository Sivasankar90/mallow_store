<?php

namespace App\Services;

use App\Exceptions\InsufficientStockException;
use App\Jobs\SendOrderConfirmationJob;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(
        protected ProductService $productService,
        protected CurrencyDenominationService $denominationService
    ) {}

    public function paginate(array $filters = []): LengthAwarePaginator
    {
        $perPage = (int) ($filters['per_page'] ?? config('store.default_per_page', 15));
        $perPage = max(1, min($perPage, (int) config('store.max_per_page', 100)));

        $query = Order::query()
            ->with(['customer:id,name,email', 'items'])
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if (! empty($filters['email'])) {
            $email = strtolower(trim($filters['email']));
            $query->whereHas('customer', function ($sub) use ($email) {
                $sub->where('email', $email);
            });
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * @param  array{
     * @return array{order: Order, idempotent_replay: bool, change_breakdown: array|null}
     */
    public function createOrder(array $payload): array
    {
        $email = strtolower(trim($payload['customer_email']));
        $providedName = isset($payload['customer_name']) ? trim((string) $payload['customer_name']) : null;
        $idempotencyKey = isset($payload['idempotency_key']) && trim((string) $payload['idempotency_key']) !== ''
            ? trim((string) $payload['idempotency_key'])
            : null;
        $counterName = isset($payload['counter_name']) && trim((string) $payload['counter_name']) !== ''
            ? trim((string) $payload['counter_name'])
            : config('store.counters.0', 'Counter 1');
        $amountPaid = isset($payload['amount_paid']) && $payload['amount_paid'] !== ''
            ? round((float) $payload['amount_paid'], 2)
            : null;

        if ($idempotencyKey !== null) {
            $existing = Order::query()
                ->with(['customer:id,name,email', 'items'])
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($existing !== null) {
                return [
                    'order' => $existing,
                    'idempotent_replay' => true,
                    'change_breakdown' => $existing->change_due !== null
                        ? $this->denominationService->breakdown((float) $existing->change_due)
                        : null,
                ];
            }
        }

        $quantitiesByProduct = [];
        foreach ($payload['items'] as $item) {
            $productId = (int) $item['product_id'];
            $qty = (int) $item['quantity'];
            $quantitiesByProduct[$productId] = ($quantitiesByProduct[$productId] ?? 0) + $qty;
        }
        ksort($quantitiesByProduct);
        $productIds = array_keys($quantitiesByProduct);

        try {
            $order = DB::transaction(function () use (
                $email,
                $providedName,
                $idempotencyKey,
                $counterName,
                $amountPaid,
                $quantitiesByProduct,
                $productIds
            ) {
                $products = Product::query()
                    ->whereIn('id', $productIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                if ($products->count() !== count($productIds)) {
                    $missing = array_values(array_diff($productIds, $products->keys()->all()));
                    throw ValidationException::withMessages([
                        'items' => ['One or more selected products could not be found: '.implode(', ', $missing)],
                    ]);
                }

                $shortages = [];
                foreach ($quantitiesByProduct as $productId => $qty) {
                    $product = $products[$productId];
                    if ($product->stock_quantity < $qty) {
                        $shortages[] = [
                            'product_id' => $product->id,
                            'product_name' => $product->name,
                            'product_code' => $product->code,
                            'requested' => $qty,
                            'available' => $product->stock_quantity,
                        ];
                    }
                }

                if ($shortages !== []) {
                    $summary = array_map(
                        fn (array $s) => "{$s['product_name']} (requested {$s['requested']}, available {$s['available']})",
                        $shortages
                    );

                    throw new InsufficientStockException(
                        'Insufficient stock for: '.implode(', ', $summary).'.',
                        $shortages
                    );
                }

                $subtotal = 0.0;
                $taxTotal = 0.0;
                $now = now();
                $orderItemsBuffer = [];

                foreach ($quantitiesByProduct as $productId => $qty) {
                    $product = $products[$productId];
                    $unitPrice = (float) $product->price;
                    $taxPercentage = (float) $product->tax_percentage;
                    $lineSubtotal = round($unitPrice * $qty, 2);
                    $lineTax = round($lineSubtotal * ($taxPercentage / 100), 2);
                    $lineTotal = round($lineSubtotal + $lineTax, 2);

                    $subtotal += $lineSubtotal;
                    $taxTotal += $lineTax;

                    $orderItemsBuffer[] = [
                        'product_id' => $product->id,
                        'product_name' => $product->name,
                        'product_code' => $product->code,
                        'quantity' => $qty,
                        'unit_price' => $unitPrice,
                        'tax_percentage' => $taxPercentage,
                        'subtotal' => $lineSubtotal,
                        'tax_amount' => $lineTax,
                        'line_total' => $lineTotal,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                $subtotal = round($subtotal, 2);
                $taxTotal = round($taxTotal, 2);
                $grandTotal = round($subtotal + $taxTotal, 2);

                $changeDue = null;
                if ($amountPaid !== null) {
                    if ($amountPaid < $grandTotal) {
                        throw ValidationException::withMessages([
                            'amount_paid' => ["Amount given ({$amountPaid}) must be at least the grand total ({$grandTotal})."],
                        ]);
                    }
                    $changeDue = round($amountPaid - $grandTotal, 2);
                }

                $affectedRows = $this->bulkDeductStock($quantitiesByProduct, $now->toDateTimeString());
                if ($affectedRows !== count($quantitiesByProduct)) {
                    throw new InsufficientStockException(
                        'Stock changed concurrently while placing the order. Please review quantities and retry.'
                    );
                }

                $customer = $this->resolveCustomer($email, $providedName);

                $order = Order::create([
                    'order_number' => $this->generateOrderNumber(),
                    'idempotency_key' => $idempotencyKey,
                    'customer_id' => $customer->id,
                    'subtotal' => $subtotal,
                    'tax_total' => $taxTotal,
                    'grand_total' => $grandTotal,
                    'amount_paid' => $amountPaid,
                    'change_due' => $changeDue,
                    'status' => 'confirmed',
                    'counter_name' => $counterName,
                ]);

                foreach ($orderItemsBuffer as &$row) {
                    $row['order_id'] = $order->id;
                }
                unset($row);

                OrderItem::insert($orderItemsBuffer);

                SendOrderConfirmationJob::dispatch($order->id)->afterCommit();

                return $order->load(['customer:id,name,email', 'items']);
            }, 3);
        } catch (QueryException $e) {
            if ($idempotencyKey !== null && $this->isUniqueConstraintViolation($e)) {
                $existing = Order::query()
                    ->with(['customer:id,name,email', 'items'])
                    ->where('idempotency_key', $idempotencyKey)
                    ->first();

                if ($existing !== null) {
                    return [
                        'order' => $existing,
                        'idempotent_replay' => true,
                        'change_breakdown' => $existing->change_due !== null
                            ? $this->denominationService->breakdown((float) $existing->change_due)
                            : null,
                    ];
                }
            }

            throw $e;
        }

        $this->productService->forgetLowStockCache();

        return [
            'order' => $order,
            'idempotent_replay' => false,
            'change_breakdown' => $order->change_due !== null
                ? $this->denominationService->breakdown((float) $order->change_due)
                : null,
        ];
    }

    /**
     * @param  array<int, int>  $quantitiesByProduct  Sorted map of [product_id => quantity]
     */
    protected function bulkDeductStock(array $quantitiesByProduct, string $timestamp): int
    {
        $caseClauses = [];
        $caseBindings = [];
        $whereConditions = [];
        $whereBindings = [];
        $ids = array_keys($quantitiesByProduct);

        foreach ($quantitiesByProduct as $productId => $qty) {
            $caseClauses[] = 'WHEN id = ? AND stock_quantity >= ? THEN stock_quantity - ?';
            $caseBindings[] = $productId;
            $caseBindings[] = $qty;
            $caseBindings[] = $qty;

            $whereConditions[] = '(id = ? AND stock_quantity >= ?)';
            $whereBindings[] = $productId;
            $whereBindings[] = $qty;
        }

        $idPlaceholders = implode(', ', array_fill(0, count($ids), '?'));
        $sql = 'UPDATE products SET stock_quantity = CASE '
            .implode(' ', $caseClauses)
            .' ELSE stock_quantity END, updated_at = ?'
            ." WHERE id IN ({$idPlaceholders}) AND (".implode(' OR ', $whereConditions).')';

        $bindings = array_merge($caseBindings, [$timestamp], $ids, $whereBindings);

        return DB::update($sql, $bindings);
    }

    protected function resolveCustomer(string $email, ?string $providedName): Customer
    {
        $customer = Customer::where('email', $email)->first();

        if ($customer === null) {
            if ($providedName === null || $providedName === '') {
                throw ValidationException::withMessages([
                    'customer_name' => ['Customer name is required for a new email address.'],
                ]);
            }

            return Customer::create([
                'name' => $providedName,
                'email' => $email,
            ]);
        }

        if ($providedName !== null && $providedName !== '' && $customer->name !== $providedName) {
            $customer->name = $providedName;
            $customer->save();
        }

        return $customer;
    }

    protected function generateOrderNumber(): string
    {
        return sprintf('INV-%s-%s', now()->format('Ymd'), strtoupper(Str::random(8)));
    }

    protected function isUniqueConstraintViolation(QueryException $e): bool
    {
        $sqlState = $e->errorInfo[0] ?? null;
        $driverCode = (int) ($e->errorInfo[1] ?? 0);

        return $sqlState === '23000' && in_array($driverCode, [1062, 19], true);
    }
}
