<?php


namespace Okay\Modules\OkayCMS\ChoiseQR\Backend\Controllers;


use Okay\Admin\Controllers\IndexAdmin;
use Okay\Modules\OkayCMS\ChoiseQR\ChoiseQRHelper;

/**
 * Вкладка "Налаштування": режим оплати (холд або одразу списання)
 */
class ChoiseQRSettingsAdmin extends IndexAdmin
{
    public function fetch(ChoiseQRHelper $choiseQRHelper)
    {
        if ($this->request->method('post')) {
            $choiseQRHelper->setPaymentMode($this->request->post('payment_mode'));
            $this->postRedirectGet->storeMessageSuccess('saved');
            $this->postRedirectGet->redirect();
        }

        $this->design->assign('payment_mode', $choiseQRHelper->getPaymentMode());
        $this->response->setContent($this->design->fetch('choiseqr_settings.tpl'));
    }
}
