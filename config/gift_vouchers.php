<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Voucher amounts and their Stripe prices
    |--------------------------------------------------------------------------
    |
    | The fixed voucher amounts (in pence, £25 to £350 in £25 steps) mapped
    | to the Stripe Price ids Sam
    | sets up in the main DRIVE Stripe account. An amount with no price id is
    | not offered on the voucher page. Each price must be a one-off GBP price
    | for exactly that amount; it is checked with Stripe before checkout.
    |
    */

    'prices' => [
        2500 => env('GIFT_VOUCHER_PRICE_25'),
        5000 => env('GIFT_VOUCHER_PRICE_50'),
        7500 => env('GIFT_VOUCHER_PRICE_75'),
        10000 => env('GIFT_VOUCHER_PRICE_100'),
        12500 => env('GIFT_VOUCHER_PRICE_125'),
        15000 => env('GIFT_VOUCHER_PRICE_150'),
        17500 => env('GIFT_VOUCHER_PRICE_175'),
        20000 => env('GIFT_VOUCHER_PRICE_200'),
        22500 => env('GIFT_VOUCHER_PRICE_225'),
        25000 => env('GIFT_VOUCHER_PRICE_250'),
        27500 => env('GIFT_VOUCHER_PRICE_275'),
        30000 => env('GIFT_VOUCHER_PRICE_300'),
        32500 => env('GIFT_VOUCHER_PRICE_325'),
        35000 => env('GIFT_VOUCHER_PRICE_350'),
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
    | Vouchers expire this many months after purchase. Claimed credit keeps
    | its voucher's end date; credit added by hand gets this many months
    | from the day it is added.
    */
    'validity_months' => (int) env('GIFT_VOUCHER_VALIDITY_MONTHS', 12),

    /*
    | Credit returned after a cancelled lesson whose original credit has
    | expired (or would expire sooner) stays usable for this many days.
    */
    'restore_grace_days' => (int) env('GIFT_VOUCHER_RESTORE_GRACE_DAYS', 30),

    /*
    | Links shown in the voucher email (app stores and web onboarding).
    */
    'app_url' => env('GIFT_VOUCHER_APP_URL'),

];
