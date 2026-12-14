<?php

return [
    // Independent opt-in; invitations contain a confidential email-only token.
    'enabled' => env('INSPECTRA_INVITATIONS_ENABLED', false),
];
