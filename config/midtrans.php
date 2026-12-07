<?php

return [
    'server_key' => env('MIDTRANS_SERVER_KEY'),
    'client_key' => env('MIDTRANS_CLIENT_KEY'),
    'is_production' => filter_var(env('MIDTRANS_IS_PRODUCTION', false), FILTER_VALIDATE_BOOLEAN),
    // Course prices are in USD; Midtrans charges in IDR.
    'usd_rate' => (int) env('MIDTRANS_USD_RATE', 16850),
];
