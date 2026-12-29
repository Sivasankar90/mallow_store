<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Resources\OrderResource;
use App\Http\Resources\ProductResource;
use App\Models\Order;
use App\Models\Product;
use App\Services\CurrencyDenominationService;
use App\Services\OrderService;
use App\Services\ProductService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(
        protected OrderService $orderService,
        protected ProductService $productService,
        protected CurrencyDenominationService $denominationService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $orders = $this->orderService->paginate($request->only([
            'email',
            'status',
            'date_from',
            'date_to',
            'per_page',
        ]));

        return response()->json([
            'success' => true,
            'data' => OrderResource::collection($orders->items()),
            'meta' => [
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'per_page' => $orders->perPage(),
                'total' => $orders->total(),
            ],
        ]);
    }

    public function show(Order $order): JsonResponse
    {
        $order->load(['customer:id,name,email', 'items']);

        return response()->json([
            'success' => true,
            'data' => [
                'order' => new OrderResource($order),
                'change_breakdown' => $order->change_due !== null
                    ? $this->denominationService->breakdown((float) $order->change_due)
                    : null,
            ],
        ]);
    }

    public function store(StoreOrderRequest $request): JsonResponse
    {
        $result = $this->orderService->createOrder($request->validated());
        $order = $result['order'];
        $affectedIds = $order->items->pluck('product_id')->unique()->values()->all();

        $updatedStocks = Product::query()
            ->select(['id', 'stock_quantity'])
            ->whereIn('id', $affectedIds)
            ->pluck('stock_quantity', 'id');

        $threshold = (int) config('store.low_stock_threshold', 10);
        $lowStockProducts = $this->productService->lowStock($threshold);

        $status = $result['idempotent_replay'] ? 200 : 201;

        return response()->json([
            'success' => true,
            'message' => $result['idempotent_replay']
                ? 'Order already processed (duplicate submission prevented).'
                : "Order {$order->order_number} created successfully.",
            'idempotent_replay' => $result['idempotent_replay'],
            'data' => [
                'order' => new OrderResource($order),
                'change_breakdown' => $result['change_breakdown'],
                'updated_stocks' => $updatedStocks,
                'low_stock_products' => ProductResource::collection($lowStockProducts),
                'low_stock_threshold' => $threshold,
            ],
        ], $status);
    }
}
