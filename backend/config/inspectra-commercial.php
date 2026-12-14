<?php
return [
    'enforce' => env('INSPECTRA_COMMERCIAL_ENFORCE', false),
    'quota_enforce' => env('INSPECTRA_QUOTA_ENFORCE', false),
    'storage_enforce' => env('INSPECTRA_STORAGE_ENFORCE', false),
    'registration' => env('INSPECTRA_REGISTRATION', false),
    'trial_version' => env('INSPECTRA_TRIAL_VERSION'),
    'trial_days' => env('INSPECTRA_TRIAL_DAYS'),
];
