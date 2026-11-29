<?php


namespace Okay\Modules\OkayCMS\ChoiseQR\Entities;


use Okay\Core\Entity\Entity;

class ChoiseQRPaymentsEntity extends Entity
{
    const STATUS_ACTIVE = 'active';
    const STATUS_DELETED = 'deleted';

    protected static $fields = [
        'id',
        'token',
        'choiseqr_number',
        'amount',
        'order_id',
        'payment_method_id',
        'status',
        'created',
        'deleted_date',
        'deleted_by',
    ];

    protected static $defaultOrderFields = [
        'id DESC',
    ];

    protected static $table = '__okaycms__choiseqr_payments';
    protected static $tableAlias = 'ocqr';

    /**
     * Видалення з бази заборонене: запис лише позначається статусом STATUS_DELETED
     */
    public function delete($ids)
    {
        return false;
    }
}
