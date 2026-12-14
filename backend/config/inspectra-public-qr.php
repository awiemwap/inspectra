<?php
return [
    // Global emergency switch. Even when enabled, every individual QR is private by default.
    'enabled' => env('INSPECTRA_PUBLIC_ASSET_QR', true),
];
