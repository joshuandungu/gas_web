<?php
/**
 * Rename this file to env.php and fill in your credentials.
 * For sandbox testing, use credentials from https://developer.safaricom.co.ke/
 */
date_default_timezone_set('Africa/Nairobi');

return [
    // --- M-Pesa Daraja credentials ---
    'DARAJA' => [
        'ENV' => 'sandbox', // 'sandbox' or 'production'
        'CONSUMER_KEY' => 'XT7jbFbpUeG0EzBJoT4yHCd70gnivoeqCAf2Ao4dI7aCJQUW',
        'CONSUMER_SECRET' => 'hfuESnzGCAYJJIgjL6JYeUhNt2UASl4S32soGhT2fk2LhmvEt0bGga6QmxACtZXu',
        'BUSINESS_SHORTCODE' => '174379', // Sandbox paybill
        'PASSKEY' => 'bfb279f9aa9bdbcf158e97dd71a467cd2e0c893059b10f78e6b72ada1ed2c919',
        // The externally reachable callback URL (use ngrok while on localhost)
        'CALLBACK_URL' => 'https://d95d6d0a76dd.ngrok-free.app/mpesa/callback.php',
        'ACCOUNT_REFERENCE' => 'Order', // Shown on the customer's M-Pesa message
        'TRANSACTION_DESC' => 'Ecommerce payment'
    ],

    // --- MySQL credentials ---
    'DB' => [
        'HOST' => '127.0.0.1',
        'USER' => 'root',
        'PASS' => '',
        'NAME' => 'mpesa_demo'
    ],
];
