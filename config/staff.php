<?php

return [
    'bootstrap' => [
        'enabled' => (bool) env('STAFF_BOOTSTRAP_ENABLED', false),
        'admin' => [
            'name' => env('STAFF_ADMIN_NAME', 'Administrateur'),
            'phone' => env('STAFF_ADMIN_PHONE'),
            'email' => env('STAFF_ADMIN_EMAIL'),
            'password' => env('STAFF_ADMIN_PASSWORD'),
        ],
    ],
];
