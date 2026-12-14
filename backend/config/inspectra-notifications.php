<?php

return [
    // Inbox generation and SMTP delivery are independent, opt-in switches.
    'generate' => env('INSPECTRA_NOTIFICATIONS_GENERATE', false),
    'email' => env('INSPECTRA_NOTIFICATIONS_EMAIL', false),
];
