<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Property profile
    |--------------------------------------------------------------------------
    | Name shown on passes and receipts, and the short property ID that is
    | signed into every QR pass. The pass holds no visitor name or unit.
    */
    'property_name' => env('BANTAYPASS_PROPERTY_NAME', 'BantayPass Demo Residences'),
    'property_id' => env('BANTAYPASS_PROPERTY_ID', 'BPDEMO'),

    'currency_symbol' => '₱',

    /*
    |--------------------------------------------------------------------------
    | Pass signing (Ed25519)
    |--------------------------------------------------------------------------
    | The signing key pair is created on first use and kept outside the web
    | root. Rotate it with: php artisan bantaypass:keys --force
    */
    'signing_key_path' => storage_path('app/private/keys/pass-signing.key'),

    /*
    |--------------------------------------------------------------------------
    | Sign-in protection
    |--------------------------------------------------------------------------
    */
    'login_max_attempts' => 5,
    'login_decay_seconds' => 60,

    /*
    |--------------------------------------------------------------------------
    | Inventory
    |--------------------------------------------------------------------------
    */
    'low_stock_threshold' => 5,
    'max_quantity_per_sale' => 20,

    /*
    |--------------------------------------------------------------------------
    | Opt-in, one-to-one face verification
    |--------------------------------------------------------------------------
    | Euclidean distance between two 128-number face descriptors. Lower means
    | more similar. 0.5 is a conservative starting point; tune it during
    | testing (false match / false non-match).
    */
    'face_match_threshold' => (float) env('BANTAYPASS_FACE_THRESHOLD', 0.5),

    /*
    |--------------------------------------------------------------------------
    | Uploaded images (prepared for display)
    |--------------------------------------------------------------------------
    */
    'images' => [
        'max_kb' => 2048,
        'product' => ['width' => 640, 'height' => 480],
        'avatar' => ['width' => 256, 'height' => 256],
        'quality' => 82,
    ],
];
