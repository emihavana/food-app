<?php

return [
    'env' => env('MPESA_ENV', 'sandbox'), // sandbox | production
    'key' => env('MPESA_CONSUMER_KEY'),
    'secret' => env('MPESA_CONSUMER_SECRET'),
    'shortcode' => env('MPESA_SHORTCODE'),
    'till' => env('MPESA_TILL'),           // only for Buy Goods (Till) accounts
    'passkey' => env('MPESA_PASSKEY'),
    // CustomerPayBillOnline for Paybill, CustomerBuyGoodsOnline for a Till
    'transaction_type' => env('MPESA_TRANSACTION_TYPE', 'CustomerPayBillOnline'),
    // Must be public HTTPS and end with /mpesa/callback/<MPESA_CALLBACK_TOKEN>
    'callback_url' => env('MPESA_CALLBACK_URL'),
    'callback_token' => env('MPESA_CALLBACK_TOKEN'),
];
