<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', $storeName ?? 'Mallow Store')</title>
    <link rel="stylesheet" href="{{ asset('css/billing.css') }}">
</head>
<body>
    <header class="topbar no-print">
        <div class="topbar-inner">
            <a href="{{ route('billing.index') }}" class="brand">
                <span class="brand-badge">M</span>
                <span>
                    {{ $storeName ?? config('store.name', 'Mallow Store') }}
                    <span class="brand-sub">Billing &amp; Inventory System</span>
                </span>
            </a>

            <button type="button" class="nav-toggle" id="nav-toggle" aria-label="Toggle navigation">
                &#9776; Menu
            </button>

            <nav class="nav-links" id="nav-links" aria-label="Primary navigation">
                <a href="{{ route('billing.index') }}" class="nav-link {{ request()->routeIs('billing.index') ? 'active' : '' }}">Billing Counter</a>
                <a href="{{ route('products.index') }}" class="nav-link {{ request()->routeIs('products.index') ? 'active' : '' }}">Products</a>
                <a href="{{ route('customers.index') }}" class="nav-link {{ request()->routeIs('customers.index') ? 'active' : '' }}">Customers</a>
                <a href="{{ route('orders.index') }}" class="nav-link {{ request()->routeIs('orders.index') ? 'active' : '' }}">Orders</a>
            </nav>
        </div>
    </header>

    <main class="container">
        @yield('content')
    </main>

    <div id="toast-container" aria-live="polite" aria-atomic="true"></div>

    @php
        $storeJsConfig = [
            'storeName' => config('store.name', 'Mallow Store'),
            'currencySymbol' => config('store.currency_symbol', '₹'),
            'lowStockThreshold' => (int) config('store.low_stock_threshold', 10),
            'denominations' => config('store.denominations', [2000, 500, 200, 100, 50, 20, 10, 5, 2, 1]),
        ];
    @endphp
    <script>
        window.STORE_CONFIG = @json($storeJsConfig);
    </script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script>
    <script src="{{ asset('js/common.js') }}"></script>
    @stack('scripts')
</body>
</html>
