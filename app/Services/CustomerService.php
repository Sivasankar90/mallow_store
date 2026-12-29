<?php

namespace App\Services;

use App\Models\Customer;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

class CustomerService
{
    public function paginate(array $filters = []): LengthAwarePaginator
    {
        $perPage = (int) ($filters['per_page'] ?? config('store.default_per_page', 15));
        $perPage = max(1, min($perPage, (int) config('store.max_per_page', 100)));

        return Customer::query()
            ->select(['id', 'name', 'email', 'created_at', 'updated_at'])
            ->withCount('orders')
            ->withSum('orders as total_spent', 'grand_total')
            ->search($filters['search'] ?? null)
            ->orderByDesc('orders_count')
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function findByEmail(string $email): ?Customer
    {
        $normalized = strtolower(trim($email));

        return Customer::query()
            ->select(['id', 'name', 'email', 'created_at', 'updated_at'])
            ->withCount('orders')
            ->withSum('orders as total_spent', 'grand_total')
            ->where('email', $normalized)
            ->first();
    }

    public function orderHistoryByEmail(string $email, int $perPage = 15): array
    {
        $customer = $this->findByEmail($email);

        if (! $customer) {
            return [
                'customer' => null,
                'orders' => null,
            ];
        }

        $perPage = max(1, min($perPage, (int) config('store.max_per_page', 100)));

        $orders = $customer->orders()
            ->with('items')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage);

        return [
            'customer' => $customer,
            'orders' => $orders,
        ];
    }

    public function create(array $data): Customer
    {
        return Customer::create([
            'name' => trim($data['name']),
            'email' => strtolower(trim($data['email'])),
        ]);
    }

    public function update(Customer $customer, array $data): Customer
    {
        if (isset($data['name'])) {
            $data['name'] = trim($data['name']);
        }
        if (isset($data['email'])) {
            $data['email'] = strtolower(trim($data['email']));
        }

        $customer->fill($data);

        if ($customer->isDirty()) {
            $customer->save();
        }

        return $customer;
    }

    public function delete(Customer $customer): void
    {
        if ($customer->orders()->exists()) {
            throw ValidationException::withMessages([
                'customer' => ['Cannot delete a customer with existing orders.'],
            ]);
        }

        $customer->delete();
    }
}
