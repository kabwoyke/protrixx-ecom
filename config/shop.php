<?php

use App\Support\Sms\LogSmsSender;

return [
    // Listed prices include VAT. Basis points: 1600 is 16%. 0 records no tax.
    'tax_rate_bps' => (int) env('SHOP_TAX_RATE_BPS', 0),

    // The most of one item a single cart may hold.
    'max_line_quantity' => 99,

    // Order attempts allowed per minute, per visitor and per phone number.
    'checkout_attempts_per_minute' => 5,

    // Unpaid orders give their stock back after this long.
    'order_expiry_minutes' => (int) env('SHOP_ORDER_EXPIRY_MINUTES', 30),

    // The class that sends text messages. LogSmsSender only writes them to the log.
    'sms_sender' => LogSmsSender::class,

    // Variants with this many or fewer left appear in the low stock list.
    'low_stock_threshold' => 5,
];
