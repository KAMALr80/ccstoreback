<?php

return [
    /*
     | When true, signed-out visitors see catalogue prices (product lists, product pages, guest cart).
     | Placing an order still needs an approved account.
     */
    'guest_prices' => (bool) env('CATALOG_GUEST_PRICES', false),

    /*
     | Below this many units a product is reported as "low_stock". Exact stock quantities are only sent to
     | buyers who can see prices; everyone else gets the in / low / out of stock status.
     */
    'low_stock_threshold' => (int) env('CATALOG_LOW_STOCK_THRESHOLD', 100),
];
