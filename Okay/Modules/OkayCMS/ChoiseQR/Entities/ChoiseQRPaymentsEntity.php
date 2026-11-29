<?php


namespace Okay\Modules\OkayCMS\ChoiseQR\Entities;


use Okay\Core\Entity\Entity;

class ChoiseQRPaymentsEntity extends Entity
{
    protected static $fields = [
        'id',
        'choiseqr_number',
        'amount',
        'order_id',
        'payment_method_id',
        'payment_url',
        'created',
    ];

    protected static $defaultOrderFields = [
        'id DESC',
    ];

    protected static $table = '__okaycms__choiseqr_payments';
    protected static $tableAlias = 'ocqr';
}
