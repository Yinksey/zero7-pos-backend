<?php

return [

    /*
    | Trading timezone. Business days, reports and receipts use this; the database stores UTC.
    */
    'timezone' => env('POS_TIMEZONE', 'Europe/London'),

    /*
    | Local hour at which a new business day starts. Orders taken before this hour
    | (e.g. 01:30 on a late service) belong to the previous trading date.
    */
    'business_day_cutoff_hour' => (int) env('POS_BUSINESS_DAY_CUTOFF_HOUR', 5),

    'currency' => env('POS_CURRENCY', 'GBP'),

    /*
    | Order numbers start at this value + 1 (first order is 1001).
    */
    'order_number_start' => (int) env('POS_ORDER_NUMBER_START', 1000),
];
