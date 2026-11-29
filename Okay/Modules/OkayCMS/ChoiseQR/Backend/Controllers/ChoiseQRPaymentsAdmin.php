<?php


namespace Okay\Modules\OkayCMS\ChoiseQR\Backend\Controllers;


use Okay\Admin\Controllers\IndexAdmin;
use Okay\Core\BackendTranslations;
use Okay\Core\EntityFactory;
use Okay\Core\Response;
use Okay\Entities\CurrenciesEntity;
use Okay\Entities\OrdersEntity;
use Okay\Modules\OkayCMS\ChoiseQR\ChoiseQRHelper;
use Okay\Modules\OkayCMS\ChoiseQR\Entities\ChoiseQRPaymentsEntity;
use Okay\Modules\OkayCMS\ChoiseQR\LiqPayLinkGenerator;

/**
 * Сторінка "Оплата замовлень ChoiseQR": створення посилань, вкладки
 * "Активні" та "Видалені" (параметр tab=deleted), видалення, дії з холдом.
 */
class ChoiseQRPaymentsAdmin extends IndexAdmin
{
    public function fetch(
        EntityFactory $entityFactory,
        LiqPayLinkGenerator $linkGenerator,
        ChoiseQRHelper $choiseQRHelper,
        BackendTranslations $backendTranslations
    ) {
        /** @var ChoiseQRPaymentsEntity $paymentsEntity */
        $paymentsEntity = $entityFactory->get(ChoiseQRPaymentsEntity::class);
        /** @var OrdersEntity $ordersEntity */
        $ordersEntity = $entityFactory->get(OrdersEntity::class);
        /** @var CurrenciesEntity $currenciesEntity */
        $currenciesEntity = $entityFactory->get(CurrenciesEntity::class);

        $paymentMethods = $linkGenerator->getLiqPayPaymentMethods();

        if ($this->request->method('post')) {
            $holdAction = $this->request->post('action');
            if ($holdAction === 'complete_hold' || $holdAction === 'cancel_hold') {
                // Підтвердження списання або зняття холду зі сторінки замовлення
                $payment = $paymentsEntity->get($this->request->post('id', 'integer'));
                if (!$this->request->post('confirm', 'boolean')) {
                    $error = 'not_confirmed';
                } elseif ($holdAction === 'complete_hold') {
                    $error = $choiseQRHelper->completeHold($payment, $this->manager);
                } else {
                    $error = $choiseQRHelper->cancelHold($payment, $this->manager);
                }

                if ($error === null) {
                    $choiseQRHelper->setFlash('success', $backendTranslations->getTranslation(
                        $holdAction === 'complete_hold' ? 'okaycms__choiseqr__hold_completed' : 'okaycms__choiseqr__hold_cancelled'
                    ));
                } else {
                    $known = $backendTranslations->getTranslation('okaycms__choiseqr__error_' . $error);
                    $text = ($known && $known !== 'okaycms__choiseqr__error_' . $error)
                        ? $known
                        : $backendTranslations->getTranslation('okaycms__choiseqr__error_liqpay') . ' ' . $error;
                    $choiseQRHelper->setFlash('error', $text);
                }

                $orderId = !empty($payment) ? (int)$payment->order_id : 0;
                Response::redirectTo($this->request->getRootUrl() . '/backend/index.php?controller=OrderAdmin&id=' . $orderId);
            }

            if ($this->request->post('action') === 'delete') {
                $error = null;
                if (!$this->request->post('confirm', 'boolean')) {
                    $error = 'not_confirmed';
                } else {
                    $error = $choiseQRHelper->delete($this->request->post('id', 'integer'), $this->manager);
                }

                if ($error === null) {
                    $this->postRedirectGet->storeMessageSuccess('deleted');
                } else {
                    $this->postRedirectGet->storeMessageError($error);
                }
                $this->postRedirectGet->redirect();
            }

            $choiseQRNumber = trim((string)$this->request->post('choiseqr_number'));
            $amount = round((float)str_replace([',', ' '], ['.', ''], (string)$this->request->post('amount')), 2);
            $paymentMethodId = $this->request->post('payment_method_id', 'integer');

            $error = null;
            if ($choiseQRNumber === '' || mb_strlen($choiseQRNumber) > 64) {
                $error = 'empty_number';
            } elseif ($amount <= 0) {
                $error = 'empty_amount';
            } elseif (empty($paymentMethods) || !$this->hasPaymentMethod($paymentMethods, $paymentMethodId)) {
                $error = 'empty_payment_method';
            } elseif ($choiseQRHelper->hasActive($choiseQRNumber)) {
                // Повторно можна створити лише після видалення попереднього
                $error = 'number_exists';
            }

            if ($error === null) {
                $description = $choiseQRHelper->getDescription($choiseQRNumber);
                $id = $choiseQRHelper->create(
                    $choiseQRNumber,
                    $amount,
                    $paymentMethodId,
                    $this->languages->getMainLanguage()->id ?? 0
                );

                // Перевіряємо, що LiqPay налаштований і посилання формується
                $payment = $paymentsEntity->get((int)$id);
                try {
                    $linkGenerator->generate($ordersEntity->get((int)$payment->order_id), $description);
                    $this->postRedirectGet->storeMessageSuccess('added');
                } catch (\Exception $e) {
                    $this->postRedirectGet->storeMessageError('link_failed');
                }

                $this->postRedirectGet->storeNewEntityId($id);
                $this->postRedirectGet->redirect();
            }

            $this->design->assign('message_error', $error);
            $this->design->assign('form', (object)[
                'choiseqr_number'   => $choiseQRNumber,
                'amount'            => $this->request->post('amount'),
                'payment_method_id' => $paymentMethodId,
            ]);
        }

        // Щойно створене посилання показуємо окремим блоком
        if ($currentId = $this->request->get('id', 'integer')) {
            $current = $paymentsEntity->get($currentId);
            if (!empty($current) && $current->status === ChoiseQRPaymentsEntity::STATUS_ACTIVE) {
                $current->payment_url = $choiseQRHelper->getPayUrl($current);
                $this->design->assign('current_payment', $current);
            }
        }

        $tab = $this->request->get('tab') === 'deleted' ? 'deleted' : 'active';
        $status = $tab === 'deleted' ? ChoiseQRPaymentsEntity::STATUS_DELETED : ChoiseQRPaymentsEntity::STATUS_ACTIVE;

        $keyword = trim((string)$this->request->get('keyword'));
        $page = max(1, $this->request->get('page', 'integer'));
        $limit = 20;
        list($payments, $count) = $choiseQRHelper->getList($status, $page, $limit, $keyword);

        $this->design->assign('tab', $tab);
        $this->design->assign('active_count', $paymentsEntity->count(['status' => ChoiseQRPaymentsEntity::STATUS_ACTIVE]));
        $this->design->assign('deleted_count', $paymentsEntity->count(['status' => ChoiseQRPaymentsEntity::STATUS_DELETED]));
        $this->design->assign('keyword', $keyword);
        $this->design->assign('main_currency', $currenciesEntity->getMainCurrency());
        $this->design->assign('payment_methods', $paymentMethods);
        $this->design->assign('payments', $payments);
        $this->design->assign('payments_count', $count);
        $this->design->assign('pages_count', ceil($count / $limit));
        $this->design->assign('current_page', $page);

        $this->response->setContent($this->design->fetch('choiseqr_payments.tpl'));
    }

    private function hasPaymentMethod(array $paymentMethods, $paymentMethodId)
    {
        foreach ($paymentMethods as $paymentMethod) {
            if ((int)$paymentMethod->id === (int)$paymentMethodId) {
                return true;
            }
        }
        return false;
    }
}
