<?php

return [
    'default' => env('PAYMENT_DEFAULT_GATEWAY', 'credit_card'),
    'gateways' => array_values(array_filter(array_map('trim', explode(',', (string) env('PAYMENT_GATEWAYS', 'credit_card,paypal'))))),
];
