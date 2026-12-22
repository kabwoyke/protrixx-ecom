<?php

$environment = env('MPESA_ENV', 'sandbox');

return [
    'env' => $environment,
    'base_url' => $environment === 'production' ? 'https://api.safaricom.co.ke' : 'https://sandbox.safaricom.co.ke',
    'consumer_key' => env('MPESA_CONSUMER_KEY'),
    'consumer_secret' => env('MPESA_CONSUMER_SECRET'),
    'shortcode' => env('MPESA_SHORTCODE'),
    'till_number' => env('MPESA_TILL_NUMBER'),
    'passkey' => env('MPESA_PASSKEY'),
    'type' => env('MPESA_TYPE', 'paybill'), // paybill | till
    'callback_url' => env('MPESA_CALLBACK_URL'),
    'callback_secret' => env('MPESA_CALLBACK_SECRET'),

    // STK prompts allowed per minute, per phone number and per visitor.
    'attempts_per_minute' => 3,

    // Tries at matching a callback to a payment before the owner is told it matches none.
    'unmatched_attempts' => 5,
];
