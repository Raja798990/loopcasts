<?php

return [
    // "mollie" (default) or "fake" (local demo / tests only; refused in production).
    'gateway' => env('PAYMENT_GATEWAY', 'mollie'),

    // Public base URL Mollie can reach for the webhook, e.g. the `ddev share` address.
    // Empty = no webhook; the status is then checked when the customer returns.
    'webhook_base_url' => env('PAYMENT_WEBHOOK_BASE_URL'),
];
