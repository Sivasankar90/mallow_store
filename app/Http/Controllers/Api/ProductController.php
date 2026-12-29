<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdjustStockRequest;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Services\ProductService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function __construct(protected ProductService $productService) {}

    public function index(Request $request): JsonResponse
    {
        $products = $this->productService->paginate($request->only([
            'search',
            'low_stock',
            'threshold',
            'sort',
            'direction',
            'per_page',
        ]));

        return response()->json([
            'success' => true,
            'data' => ProductResource::collection($products->items()),
            'meta' => [
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'per_page' => $products->perPage(),
                'total' => $products->total(),
                'low_stock_threshold' => (int) config('store.low_stock_threshold', 10),
            ],
        ]);
    }

    public function catalog(Request $request): JsonResponse
    {
        $limit = $request->filled('limit') ? (int) $request->input('limit') : null;
        $products = $this->productService->catalog($request->input('search'), $limit);

        return response()->json([
            'success' => true,
            'data' => ProductResource::collection($products),
            'meta' => [
                'count' => $products->count(),
                'low_stock_threshold' => (int) config('store.low_stock_threshold', 10),
            ],
        ]);
    }

    public function lowStock(Request $request): JsonResponse
    {
        $threshold = $request->filled('threshold')
            ? max(0, (int) $request->input('threshold'))
            : (int) config('store.low_stock_threshold', 10);

        $products = $this->productService->lowStock($threshold);

        return response()->json([
            'success' => true,
            'data' => ProductResource::collection($products),
            'meta' => [
                'threshold' => $threshold,
                'count' => $products->count(),
            ],
        ]);
    }

    public function show(Product $product): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => new ProductResource($product),
        ]);
    }

    public function store(StoreProductRequest $request): JsonResponse
    {
        $product = $this->productService->create($request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Product created successfully.',
            'data' => new ProductResource($product),
        ], 201);
    }

    public function update(UpdateProductRequest $request, Product $product): JsonResponse
    {
        $updated = $this->productService->update($product, $request->validated());

        return response()->json([
            'success' => true,
            'message' => $updated->wasChanged() ? 'Product updated successfully.' : 'No changes detected.',
            'data' => new ProductResource($updated),
        ]);
    }

    public function adjustStock(AdjustStockRequest $request, Product $product): JsonResponse
    {
        $updated = $this->productService->adjustStock(
            $product,
            (int) $request->validated('adjustment')
        );

        return response()->json([
            'success' => true,
            'message' => 'Stock updated successfully.',
            'data' => new ProductResource($updated),
        ]);
    }

    public function destroy(Product $product): JsonResponse
    {
        $this->productService->delete($product);

        return response()->json([
            'success' => true,
            'message' => 'Product deleted successfully.',
        ]);
    }
}
