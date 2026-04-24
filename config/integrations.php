<?php

return [

    'erp' => [
        'base_url' => env('ERP_BASE_URL', 'https://mock-erp.weclapp.com/webapp/api/v1'),
        'api_key'  => env('ERP_API_KEY'),
    ],

    'shopify' => [
        'store_url'   => env('SHOPIFY_STORE_URL'),
        'api_key'     => env('SHOPIFY_API_KEY'),
        'api_secret'  => env('SHOPIFY_API_SECRET'),
        'api_version' => env('SHOPIFY_API_VERSION', '2024-01'),
        'location_id' => env('SHOPIFY_LOCATION_ID'),
    ],

    'stripe' => [
        'key'            => env('STRIPE_KEY'),
        'secret'         => env('STRIPE_SECRET'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
    ],

    'elasticsearch' => [
        'host'         => env('ELASTICSEARCH_HOST', 'http://localhost:9200'),
        'index_orders' => env('ELASTICSEARCH_INDEX_ORDERS', 'orders'),
    ],

];
