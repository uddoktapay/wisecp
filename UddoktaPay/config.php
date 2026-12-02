<?php
return [
    'meta'     => [
        'name'                   => 'UddoktaPay',
        'version'                => '2.0.0',
        'logo'                   => 'logo.png',
        'card-storage-supported' => false,
        'auto-payment-supported' => false,
        'standard-card-form'     => false,
        'embedded-pane'          => true,
    ],
    'settings' => [
        'api_key'              => '',
        'api_url'              => 'https://sandbox.uddoktapay.com',
        'exchange_rate'        => '1',
        'commission_rate'      => 0,
        'force_convert_to'     => 0,
        'min_amount'           => 0,
        'max_amount'           => 0,
        'amount_limit_cid'     => 0,
        'accepted_countries'   => [],
        'unaccepted_countries' => [],
    ],
];
