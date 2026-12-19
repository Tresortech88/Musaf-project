<?php
return [
    'api_key'     => env('CINETPAY_API_KEY'),
    'site_id'     => env('CINETPAY_SITE_ID'),
    'secret_key'  => env('CINETPAY_SECRET_KEY'),
    'base_url'    => env('CINETPAY_BASE_URL', 'https://api-checkout.cinetpay.com/v2'),
    'currency'    => env('CINETPAY_CURRENCY', 'USD'),
    'channels'    => env('CINETPAY_CHANNELS', 'MOBILE_MONEY'), // ALL | MOBILE_MONEY | CREDIT_CARD | WALLET
    // La doc indique "amount: Integer" : on force des montants entiers en USD (acompte arrondi au dollar supérieur).
    'integer_amounts' => (bool) env('CINETPAY_INTEGER_AMOUNTS', true),
    // URL publique (ngrok, domaine). CinetPay refuse localhost pour notify_url et return_url.
    'public_url'  => env('CINETPAY_PUBLIC_URL'),
];
