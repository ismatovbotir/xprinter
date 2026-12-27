<?php

// Reseller subscription (decided 2026-11-29; free period 1 → 3 months on 2026-12-27): the free trial starts when a company adds its
// first product to its assortment; after that the monthly fee keeps its offers public.
// Payments are offline (bank transfer) and recorded by the admin.
return [
    'trial_days'    => (int) env('SUBSCRIPTION_TRIAL_DAYS', 90),
    'monthly_price' => (int) env('SUBSCRIPTION_MONTHLY_PRICE', 500000),   // UZS
];
