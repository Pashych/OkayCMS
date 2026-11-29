<?php

namespace Okay\Modules\OkayCMS\ChoiseQR;

return [
    'OkayCMS_ChoiseQR_pay' => [
        'slug' => '/choiseqr/pay/{$token}',
        'patterns' => [
            '{$token}' => '([a-f0-9]{32})',
        ],
        'params' => [
            'controller' => __NAMESPACE__ . '\Controllers\PayController',
            'method' => 'pay',
        ],
    ],
    'OkayCMS_ChoiseQR_callback' => [
        'slug' => '/choiseqr/callback',
        'params' => [
            'controller' => __NAMESPACE__ . '\Controllers\CallbackController',
            'method' => 'callback',
        ],
    ],
];
