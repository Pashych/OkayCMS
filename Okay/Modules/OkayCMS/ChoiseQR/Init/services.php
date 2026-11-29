<?php


namespace Okay\Modules\OkayCMS\ChoiseQR;


use Okay\Core\EntityFactory;
use Okay\Core\Money;
use Okay\Core\Notify;
use Okay\Core\Settings;
use Okay\Core\OkayContainer\Reference\ServiceReference as SR;

return [
    LiqPayLinkGenerator::class => [
        'class' => LiqPayLinkGenerator::class,
        'arguments' => [
            new SR(EntityFactory::class),
            new SR(Money::class),
        ],
    ],
    ChoiseQRHelper::class => [
        'class' => ChoiseQRHelper::class,
        'arguments' => [
            new SR(EntityFactory::class),
            new SR(Settings::class),
            new SR(LiqPayLinkGenerator::class),
            new SR(Notify::class),
        ],
    ],
];
