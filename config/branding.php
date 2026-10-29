<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Brand
    |--------------------------------------------------------------------------
    |
    | Used until an administrator saves brand settings from the UI.
    |
    */

    'defaults' => [
        'brand_name' => env('BRAND_NAME', 'DocuChat'),
        'primary_color' => env('BRAND_PRIMARY_COLOR', '#4f46e5'),
        'support_email' => env('BRAND_SUPPORT_EMAIL', 'support@example.com'),
    ],

];
