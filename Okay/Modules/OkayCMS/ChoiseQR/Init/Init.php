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
            (new EntityField('token'))->setTypeVarchar(32, false)->setIndexUnique(),
            (new EntityField('choiseqr_number'))->setTypeVarchar(64, false)->setIndex(),
            (new EntityField('amount'))->setTypeDecimal('10,2', false),
            (new EntityField('order_id'))->setTypeInt(11)->setIndex(),
            (new EntityField('payment_method_id'))->setTypeInt(11),
            (new EntityField('status'))->setTypeVarchar(16, false)->setDefault(ChoiseQRPaymentsEntity::STATUS_ACTIVE)->setIndex(),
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

        $this->registerBackendController('ChoiseQRDeletedAdmin');
        $this->addBackendControllerPermission('ChoiseQRDeletedAdmin', self::PERMISSION);

        // Окремий розділ меню "Оплата ChoiseQR" з вкладками "Активні" та "Видалені"
        $this->extendBackendMenu('okaycms__choiseqr__menu_title', [
            'okaycms__choiseqr__menu_active'  => ['ChoiseQRPaymentsAdmin'],
            'okaycms__choiseqr__menu_deleted' => ['ChoiseQRDeletedAdmin'],
        ], '<svg width="20" height="20" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path fill="currentColor" d="M3 3h8v8H3V3zm2 2v4h4V5H5zm8-2h8v8h-8V3zm2 2v4h4V5h-4zM3 13h8v8H3v-8zm2 2v4h4v-4H5zm8-2h2v2h-2v-2zm4 0h4v2h-4v-2zm-4 4h4v4h-4v-4zm6 0h2v4h-4v-2h2v-2z"/></svg>');
    }
}
