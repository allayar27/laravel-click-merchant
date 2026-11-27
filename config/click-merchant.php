
<?php

return [

    'base_url' => env('CLICK_BASE_URL', 'https://api.click.uz/v2/merchant'),

    'service_id' => env('CLICK_SERVICE_ID'),

    'merchant_user_id' => env('CLICK_MERCHANT_USER_ID'),

    'secret_key' => env('CLICK_SECRET_KEY'),

    'timeout' => 15,

    'connect_timeout' => 5,
];
