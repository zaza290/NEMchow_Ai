<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Payment Types (Single Source of Truth)
    |--------------------------------------------------------------------------
    | The array keys MUST stay in sync with the database check constraints on
    | `orders.payment_method` and `payments.method`. Every controller and Vue
    | component reads these values from here (or from the shared Inertia prop
    | `paymentTypes`) so the list is never hardcoded in several places.
    */
    'types' => [
        'cod' => [
            'key' => 'cod',
            'label' => 'Cash on Delivery',
            'short' => 'COD',
            'icon' => 'bi-cash',
            'brand_color' => null,
            'requires_account_number' => false,
            'settles_instantly' => true,
        ],
        'gcash' => [
            'key' => 'gcash',
            'label' => 'GCash',
            'short' => 'GCash',
            'icon' => 'bi-phone',
            'brand_color' => '#007DFE',
            'requires_account_number' => true,
            'settles_instantly' => false,
        ],
        'paymaya' => [
            'key' => 'paymaya',
            'label' => 'Maya (PayMaya)',
            'short' => 'PayMaya',
            'icon' => 'bi-credit-card',
            'brand_color' => '#00E58B',
            'requires_account_number' => true,
            'settles_instantly' => false,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Default Payment Type
    |--------------------------------------------------------------------------
    */
    'default' => 'cod',

    /*
    |--------------------------------------------------------------------------
    | Payment Statuses
    |--------------------------------------------------------------------------
    | Vocabulary used by `payments.status` (see App\Models\Payment constants).
    */
    'statuses' => [
        'pending' => 'Pending',
        'paid' => 'Paid',
        'failed' => 'Failed',
    ],

];
