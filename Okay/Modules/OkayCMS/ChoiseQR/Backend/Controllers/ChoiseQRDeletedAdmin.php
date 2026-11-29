<?php


namespace Okay\Modules\OkayCMS\ChoiseQR\Backend\Controllers;


use Okay\Admin\Controllers\IndexAdmin;
use Okay\Core\EntityFactory;
use Okay\Entities\CurrenciesEntity;
use Okay\Modules\OkayCMS\ChoiseQR\ChoiseQRHelper;
use Okay\Modules\OkayCMS\ChoiseQR\Entities\ChoiseQRPaymentsEntity;

/**
 * Вкладка "Видалені": лише перегляд, відновлення не передбачене
 */
class ChoiseQRDeletedAdmin extends IndexAdmin
{
    public function fetch(EntityFactory $entityFactory, ChoiseQRHelper $choiseQRHelper)
    {
        /** @var CurrenciesEntity $currenciesEntity */
        $currenciesEntity = $entityFactory->get(CurrenciesEntity::class);

        $keyword = trim((string)$this->request->get('keyword'));
        $page = max(1, $this->request->get('page', 'integer'));
        $limit = 20;
        list($payments, $count) = $choiseQRHelper->getList(ChoiseQRPaymentsEntity::STATUS_DELETED, $page, $limit, $keyword);

        $this->design->assign('keyword', $keyword);
        $this->design->assign('main_currency', $currenciesEntity->getMainCurrency());
        $this->design->assign('payments', $payments);
        $this->design->assign('payments_count', $count);
        $this->design->assign('pages_count', ceil($count / $limit));
        $this->design->assign('current_page', $page);

        $this->response->setContent($this->design->fetch('choiseqr_deleted.tpl'));
    }
}
