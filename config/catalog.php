<?php

return [
    /*
     | When true, signed-out visitors see catalogue prices (product lists, product pages, guest cart).
     | Placing an order still needs an approved account.
     */
    'guest_prices' => (bool) env('CATALOG_GUEST_PRICES', false),
];
