<?php

use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ProductController;
use Illuminate\Support\Facades\Route;

Route::prefix('products')->group(function () {
    Route::get('/', [ProductController::class, 'index']);
    Route::get('/catalog', [ProductController::class, 'catalog']);
    Route::get('/low-stock', [ProductController::class, 'lowStock']);
    Route::post('/', [ProductController::class, 'store']);
    Route::get('/{product}', [ProductController::class, 'show'])->whereNumber('product');
    Route::put('/{product}', [ProductController::class, 'update'])->whereNumber('product');
    Route::patch('/{product}/stock', [ProductController::class, 'adjustStock'])->whereNumber('product');
    Route::delete('/{product}', [ProductController::class, 'destroy'])->whereNumber('product');
});

Route::prefix('customers')->group(function () {
    Route::get('/', [CustomerController::class, 'index']);
    Route::get('/lookup', [CustomerController::class, 'lookup']);
    Route::get('/orders', [CustomerController::class, 'orderHistory']);
    Route::get('/{email}/orders', [CustomerController::class, 'orderHistory'])->where('email', '.+');
    Route::post('/', [CustomerController::class, 'store']);
    Route::put('/{customer}', [CustomerController::class, 'update'])->whereNumber('customer');
    Route::delete('/{customer}', [CustomerController::class, 'destroy'])->whereNumber('customer');
});

Route::prefix('orders')->group(function () {
    Route::get('/', [OrderController::class, 'index']);
    Route::post('/', [OrderController::class, 'store']);
    Route::get('/{order}', [OrderController::class, 'show'])->whereNumber('order');
});
