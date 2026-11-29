<?php


namespace Okay\Modules\OkayCMS\ChoiseQR\Init;


use Okay\Core\Design;
use Okay\Core\Modules\AbstractInit;
use Okay\Core\Modules\EntityField;
use Okay\Modules\OkayCMS\ChoiseQR\ChoiseQRHelper;
use Okay\Modules\OkayCMS\ChoiseQR\Entities\ChoiseQRPaymentsEntity;

class Init extends AbstractInit
{
    const PERMISSION = 'okaycms__choiseqr';

    public function install()
    {
        // Сторінка модуля в списку модулів - його налаштування
        $this->setBackendMainController('ChoiseQRSettingsAdmin');

        $this->migrateEntityTable(ChoiseQRPaymentsEntity::class, [
            (new EntityField('id'))->setIndexPrimaryKey()->setTypeInt(11, false)->setAutoIncrement(),
            (new EntityField('token'))->setTypeVarchar(32, false)->setIndexUnique(),
            (new EntityField('choiseqr_number'))->setTypeVarchar(64, false)->setIndex(),
            (new EntityField('amount'))->setTypeDecimal('10,2', false),
            (new EntityField('order_id'))->setTypeInt(11)->setIndex(),
            (new EntityField('payment_method_id'))->setTypeInt(11),
            (new EntityField('status'))->setTypeVarchar(16, false)->setDefault(ChoiseQRPaymentsEntity::STATUS_ACTIVE)->setIndex(),
            (new EntityField('payment_mode'))->setTypeVarchar(8, false)->setDefault(ChoiseQRPaymentsEntity::MODE_HOLD),
            (new EntityField('liqpay_order_id'))->setTypeVarchar(64),
            (new EntityField('liqpay_payment_id'))->setTypeVarchar(64),
            (new EntityField('liqpay_status'))->setTypeVarchar(32),
            (new EntityField('liqpay_error'))->setTypeVarchar(255),
            (new EntityField('held_date'))->setTypeDatetime(),
            (new EntityField('completed_date'))->setTypeDatetime(),
            (new EntityField('created'))->setTypeDatetime(),
            (new EntityField('deleted_date'))->setTypeDatetime(),
            (new EntityField('deleted_by'))->setTypeVarchar(255),
        ]);
    }

    public function init()
    {
        $this->addPermission(self::PERMISSION);

        $this->registerBackendController('ChoiseQRPaymentsAdmin');
        $this->addBackendControllerPermission('ChoiseQRPaymentsAdmin', self::PERMISSION);

        $this->registerBackendController('ChoiseQRSettingsAdmin');
        $this->addBackendControllerPermission('ChoiseQRSettingsAdmin', self::PERMISSION);

        // Блок зі статусом LiqPay і кнопкою підтвердження списання на сторінці замовлення
        $this->addBackendBlock(
            'order_payment_info',
            'order_payment_info_block.tpl',
            function (Design $design, ChoiseQRHelper $choiseQRHelper) {
                $order = $design->getVar('order');
                if (!empty($order->id)) {
                    $design->assign('choiseqr_payment', $choiseQRHelper->findByOrderId($order->id));
                    $design->assign('choiseqr_flash', $choiseQRHelper->pullFlash());
                }
            }
        );

        // Пункт меню в розділі "Замовлення"
        $this->extendBackendMenu('left_orders', [
            'okaycms__choiseqr__menu_title' => ['ChoiseQRPaymentsAdmin'],
        ]);
    }

    /**
     * Для вже встановленого модуля: сторінка модуля веде на налаштування
     */
    public function update_1_0_1()
    {
        $this->setBackendMainController('ChoiseQRSettingsAdmin');
    }
}
