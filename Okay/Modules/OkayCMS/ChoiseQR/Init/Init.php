<?php


namespace Okay\Modules\OkayCMS\ChoiseQR\Init;


use Okay\Core\Modules\AbstractInit;
use Okay\Core\Modules\EntityField;
use Okay\Modules\OkayCMS\ChoiseQR\Entities\ChoiseQRPaymentsEntity;

class Init extends AbstractInit
{
    const PERMISSION = 'okaycms__choiseqr';

    public function install()
    {
        $this->setBackendMainController('ChoiseQRPaymentsAdmin');

        $this->migrateEntityTable(ChoiseQRPaymentsEntity::class, [
            (new EntityField('id'))->setIndexPrimaryKey()->setTypeInt(11, false)->setAutoIncrement(),
            (new EntityField('choiseqr_number'))->setTypeVarchar(64, false)->setIndex(),
            (new EntityField('amount'))->setTypeDecimal('10,2', false),
            (new EntityField('order_id'))->setTypeInt(11)->setIndex(),
            (new EntityField('payment_method_id'))->setTypeInt(11),
            (new EntityField('payment_url'))->setTypeText()->setNullable(),
            (new EntityField('created'))->setTypeDatetime(),
        ]);
    }

    public function init()
    {
        $this->addPermission(self::PERMISSION);

        $this->registerBackendController('ChoiseQRPaymentsAdmin');
        $this->addBackendControllerPermission('ChoiseQRPaymentsAdmin', self::PERMISSION);

        $this->extendBackendMenu('left_orders', [
            'okaycms__choiseqr__menu_title' => ['ChoiseQRPaymentsAdmin'],
        ]);
    }
}
