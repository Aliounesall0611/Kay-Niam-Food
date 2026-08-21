<?php

return [
    'name' => env('BUSINESS_NAME', 'Kaay Niam Food'),
    'slogan' => env('BUSINESS_SLOGAN', 'Bon goût • Bonheur • Partage'),
    'address' => env('BUSINESS_ADDRESS', 'À côté de la salle Diouf Khéweul Fitness, à Bambey'),
    'city' => env('BUSINESS_CITY', 'Bambey'),
    'phones' => [
        ['display' => env('BUSINESS_PHONE_1_DISPLAY', '71 102 00 73'), 'href' => env('BUSINESS_PHONE_1_HREF', '+221711020073')],
        ['display' => env('BUSINESS_PHONE_2_DISPLAY', '77 835 63 43'), 'href' => env('BUSINESS_PHONE_2_HREF', '+221778356343')],
        ['display' => env('BUSINESS_PHONE_3_DISPLAY', '76 222 34 71'), 'href' => env('BUSINESS_PHONE_3_HREF', '+221762223471')],
        ['display' => env('BUSINESS_PHONE_4_DISPLAY', '77 261 75 71'), 'href' => env('BUSINESS_PHONE_4_HREF', '+221772617571')],
    ],
];
