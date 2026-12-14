<?php
return [
    'enabled' => env('INSPECTRA_BILLING_ENABLED', false),
    'payee' => env('INSPECTRA_BILLING_PAYEE', ''),
    'currency' => env('INSPECTRA_BILLING_CURRENCY', 'IDR'),
];
