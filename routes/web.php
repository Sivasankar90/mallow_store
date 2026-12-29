<?php

use App\Http\Controllers\BillingPageController;
use Illuminate\Support\Facades\Route;

Route::get('/', [BillingPageController::class, 'index'])->name('billing.index');
Route::get('/products', [BillingPageController::class, 'products'])->name('products.index');
Route::get('/customers', [BillingPageController::class, 'customers'])->name('customers.index');
Route::get('/orders', [BillingPageController::class, 'orders'])->name('orders.index');
Route::get('/orders/{order}/invoice', [BillingPageController::class, 'invoice'])->whereNumber('order')->name('orders.invoice');
