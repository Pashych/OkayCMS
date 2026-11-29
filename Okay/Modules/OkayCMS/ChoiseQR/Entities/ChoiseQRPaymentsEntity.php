<?php


namespace Okay\Modules\OkayCMS\ChoiseQR\Entities;


use Okay\Core\Entity\Entity;

class ChoiseQRPaymentsEntity extends Entity
{
    const STATUS_ACTIVE = 'active';
    const STATUS_DELETED = 'deleted';

    const MODE_PAY = 'pay';
    const MODE_HOLD = 'hold';

    /** Статуси LiqPay, які зберігаються в liqpay_status */
    const LIQPAY_HOLD_WAIT = 'hold_wait';
    const LIQPAY_SUCCESS = 'success';

    protected static $fields = [
        'id',
        'token',
        'choiseqr_number',
        'amount',
        'order_id',
        'payment_method_id',
        'status',
        'payment_mode',
        'liqpay_order_id',
        'liqpay_payment_id',
        'liqpay_status',
        'liqpay_error',
        'held_date',
        'completed_date',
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
