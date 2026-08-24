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
        'secretary' => [
            'name' => env('STAFF_SECRETARY_NAME', 'Secrétaire'),
            'phone' => env('STAFF_SECRETARY_PHONE'),
            'email' => env('STAFF_SECRETARY_EMAIL'),
            'password' => env('STAFF_SECRETARY_PASSWORD'),
        ],
    ],
];
