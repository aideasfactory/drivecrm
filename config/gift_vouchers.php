<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Voucher amounts and their Stripe prices
    |--------------------------------------------------------------------------
    |
    | The fixed voucher amounts (in pence) mapped to the Stripe Price ids Sam
    | sets up in the main DRIVE Stripe account. An amount with no price id is
    | not offered on the voucher page. Each price must be a one-off GBP price
    | for exactly that amount; it is checked with Stripe before checkout.
    |
    */

    'prices' => [
        2000 => env('GIFT_VOUCHER_PRICE_20'),
        5000 => env('GIFT_VOUCHER_PRICE_50'),
        7500 => env('GIFT_VOUCHER_PRICE_75'),
        10000 => env('GIFT_VOUCHER_PRICE_100'),
        15000 => env('GIFT_VOUCHER_PRICE_150'),
        20000 => env('GIFT_VOUCHER_PRICE_200'),
        30000 => env('GIFT_VOUCHER_PRICE_300'),
    ],

    /*
    | Longest personal message a buyer can add (plain text).
    */
    'message_max_length' => (int) env('GIFT_VOUCHER_MESSAGE_MAX_LENGTH', 500),

    /*
    | Wrong-code protection: after this many failed redeem attempts by the
    | same learner (or device/IP) within the decay window, further attempts
    | are refused until the window passes.
    */
    'redeem_max_attempts' => (int) env('GIFT_VOUCHER_REDEEM_MAX_ATTEMPTS', 5),
    'redeem_decay_seconds' => (int) env('GIFT_VOUCHER_REDEEM_DECAY_SECONDS', 900),

    /*
    | Pending checkouts younger than this many days are re-checked with Stripe
    | by `gift-vouchers:reconcile`, so a voucher is still created if both the
    | success page and the webhook were missed.
    */
    'reconcile_days' => (int) env('GIFT_VOUCHER_RECONCILE_DAYS', 7),

    /*
    | Links shown in the voucher email (app stores and web onboarding).
    */
    'app_url' => env('GIFT_VOUCHER_APP_URL'),

];
