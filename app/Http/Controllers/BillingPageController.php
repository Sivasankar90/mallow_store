<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\CurrencyDenominationService;
use Illuminate\View\View;

class BillingPageController extends Controller
{
    public function index(): View
    {
        return view('billing.index', [
            'storeName' => config('store.name', 'Mallow Store'),
            'currencySymbol' => config('store.currency_symbol', '₹'),
            'lowStockThreshold' => (int) config('store.low_stock_threshold', 10),
            'counters' => config('store.counters', ['Counter 1']),
            'denominations' => config('store.denominations', [2000, 500, 200, 100, 50, 20, 10, 5, 2, 1]),
        ]);
    }

    public function products(): View
    {
        return view('products.index', [
            'storeName' => config('store.name', 'Mallow Store'),
            'currencySymbol' => config('store.currency_symbol', '₹'),
            'lowStockThreshold' => (int) config('store.low_stock_threshold', 10),
        ]);
    }

    public function customers(): View
    {
        return view('customers.index', [
            'storeName' => config('store.name', 'Mallow Store'),
            'currencySymbol' => config('store.currency_symbol', '₹'),
        ]);
    }

    public function orders(): View
    {
        return view('orders.index', [
            'storeName' => config('store.name', 'Mallow Store'),
            'currencySymbol' => config('store.currency_symbol', '₹'),
        ]);
    }

    public function invoice(Order $order, CurrencyDenominationService $denominationService): View
    {
        $order->load(['customer', 'items']);

        return view('orders.invoice', [
            'order' => $order,
            'storeName' => config('store.name', 'Mallow Store'),
            'currencySymbol' => config('store.currency_symbol', '₹'),
            'changeBreakdown' => $order->change_due !== null
                ? $denominationService->breakdown((float) $order->change_due)
                : null,
        ]);
    }
}
