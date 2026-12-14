<?php

return [
    // Inbox generation and SMTP delivery are independent, opt-in switches.
    'demo_schedule' => env('INSPECTRA_DEMO_TASK_SCHEDULE', false),
    'generate' => env('INSPECTRA_NOTIFICATIONS_GENERATE', false),
    'escalation' => env('INSPECTRA_NOTIFICATIONS_ESCALATION', false),
    'email' => env('INSPECTRA_NOTIFICATIONS_EMAIL', false),
];
