<?php

return [

    'low_stock_threshold' => (int) env('LOW_STOCK_THRESHOLD', 10),

    'name' => env('STORE_NAME', 'Mallow Store'),
    'currency_symbol' => env('STORE_CURRENCY_SYMBOL', '₹'),
    'currency_code' => env('STORE_CURRENCY_CODE', 'INR'),

    'denominations' => [2000, 500, 200, 100, 50, 20, 10, 5, 2, 1],

    'counters' => ['Counter 1', 'Counter 2', 'Counter 3'],

    'default_per_page' => 15,
    'max_per_page' => 100,
    'catalog_limit' => 250,
];
