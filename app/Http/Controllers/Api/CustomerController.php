<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCustomerRequest;
use App\Http\Requests\UpdateCustomerRequest;
use App\Http\Resources\CustomerResource;
use App\Http\Resources\OrderResource;
use App\Models\Customer;
use App\Services\CustomerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function __construct(protected CustomerService $customerService) {}

    public function index(Request $request): JsonResponse
    {
        $customers = $this->customerService->paginate($request->only(['search', 'per_page']));

        return response()->json([
            'success' => true,
            'data' => CustomerResource::collection($customers->items()),
            'meta' => [
                'current_page' => $customers->currentPage(),
                'last_page' => $customers->lastPage(),
                'per_page' => $customers->perPage(),
                'total' => $customers->total(),
            ],
        ]);
    }

    public function lookup(Request $request): JsonResponse
    {
        $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
        ]);

        $customer = $this->customerService->findByEmail((string) $request->input('email'));

        if (! $customer) {
            return response()->json([
                'success' => true,
                'found' => false,
                'data' => null,
            ]);
        }

        return response()->json([
            'success' => true,
            'found' => true,
            'data' => new CustomerResource($customer),
        ]);
    }

    public function orderHistory(Request $request, ?string $email = null): JsonResponse
    {
        $targetEmail = $email ?? (string) $request->query('email', '');
        $request->merge(['email' => $targetEmail]);

        $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $result = $this->customerService->orderHistoryByEmail(
            (string) $request->input('email'),
            (int) $request->input('per_page', config('store.default_per_page', 15))
        );

        if (! $result['customer']) {
            return response()->json([
                'success' => false,
                'message' => 'Customer not found for the provided email.',
                'data' => null,
            ], 404);
        }

        $orders = $result['orders'];

        return response()->json([
            'success' => true,
            'data' => [
                'customer' => new CustomerResource($result['customer']),
                'orders' => OrderResource::collection($orders->items()),
            ],
            'meta' => [
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'per_page' => $orders->perPage(),
                'total' => $orders->total(),
            ],
        ]);
    }

    public function store(StoreCustomerRequest $request): JsonResponse
    {
        $customer = $this->customerService->create($request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Customer created successfully.',
            'data' => new CustomerResource($customer),
        ], 201);
    }

    public function update(UpdateCustomerRequest $request, Customer $customer): JsonResponse
    {
        $updated = $this->customerService->update($customer, $request->validated());

        return response()->json([
            'success' => true,
            'message' => $updated->wasChanged() ? 'Customer updated successfully.' : 'No changes detected.',
            'data' => new CustomerResource($updated),
        ]);
    }

    public function destroy(Customer $customer): JsonResponse
    {
        $this->customerService->delete($customer);

        return response()->json([
            'success' => true,
            'message' => 'Customer deleted successfully.',
        ]);
    }
}
