<?php
return [
    'name'               => 'UddoktaPay',
    'description'        => 'Accept bKash, Nagad, Rocket, Upay and other Bangladeshi payment methods through UddoktaPay.',
    'api-key'            => 'API Key',
    'api-key-desc'       => 'Found in your UddoktaPay panel under Brand Settings.',
    'api-url'            => 'API URL',
    'api-url-desc'       => 'Your UddoktaPay panel address, for example https://pay.yourdomain.com',
    'exchange-rate'      => 'Exchange Rate',
    'exchange-rate-desc' => 'BDT per 1 unit of the checkout currency, used when the checkout is not in BDT. Leave 1 if Forced Currency is set to BDT.',
    'pay-button'         => 'Pay with UddoktaPay',
    'error-create'       => 'Unable to start the payment. Please try again.',
    'error-verification' => 'The payment could not be verified.',
    'error-declined'     => 'The payment was not completed.',
    'error-amount'       => 'The paid amount does not match the invoice total.',
];
