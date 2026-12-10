<?php

return [
    'domain' => env('SMART_EVENT_DOMAIN', 'smart-event.test'),
    'local_prefix' => env('SMART_EVENT_LOCAL_PREFIX', 'smart-event'),
    'brand_name' => env('SMART_EVENT_BRAND_NAME', 'NUIST Smart Event'),
    'brand_tagline' => env('SMART_EVENT_BRAND_TAGLINE', 'One Card, All Access.'),
    'logo_max_kb' => 2048,
    'background_max_kb' => 5120,
    'allowed_image_mimes' => ['png', 'jpg', 'jpeg', 'webp'],
];
