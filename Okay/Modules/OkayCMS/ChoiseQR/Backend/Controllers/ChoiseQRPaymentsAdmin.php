<?php


namespace Okay\Modules\OkayCMS\ChoiseQR\Backend\Controllers;


use Okay\Admin\Controllers\IndexAdmin;
use Okay\Core\BackendTranslations;
use Okay\Core\EntityFactory;
use Okay\Entities\CurrenciesEntity;
use Okay\Entities\OrdersEntity;
use Okay\Entities\PurchasesEntity;
use Okay\Modules\OkayCMS\ChoiseQR\Entities\ChoiseQRPaymentsEntity;
use Okay\Modules\OkayCMS\ChoiseQR\LiqPayLinkGenerator;
use Psr\Log\LoggerInterface;

class ChoiseQRPaymentsAdmin extends IndexAdmin
{
    public function fetch(
        EntityFactory $entityFactory,
        LiqPayLinkGenerator $linkGenerator,
        BackendTranslations $backendTranslations,
        LoggerInterface $logger
    ) {
        /** @var ChoiseQRPaymentsEntity $choiseQRPaymentsEntity */
        $choiseQRPaymentsEntity = $entityFactory->get(ChoiseQRPaymentsEntity::class);

        /** @var OrdersEntity $ordersEntity */
        $ordersEntity = $entityFactory->get(OrdersEntity::class);

        /** @var PurchasesEntity $purchasesEntity */
        $purchasesEntity = $entityFactory->get(PurchasesEntity::class);

        $paymentMethods = $linkGenerator->getLiqPayPaymentMethods();

        if ($this->request->method('post')) {
            if ($this->request->post('action') === 'delete') {
                $id = $this->request->post('id', 'integer');
                if (!empty($id)) {
                    // Видаляється лише запис посилання, замовлення лишається
                    $choiseQRPaymentsEntity->delete($id);
                    $this->postRedirectGet->storeMessageSuccess('deleted');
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
            } elseif ($choiseQRPaymentsEntity->count(['choiseqr_number' => $choiseQRNumber]) > 0) {
                $error = 'number_exists';
            }

            if ($error === null) {
                $description = sprintf($backendTranslations->getTranslation('okaycms__choiseqr__payment_description'), $choiseQRNumber);

                // Створюємо замовлення OkayCMS з однією позицією на всю суму
                $orderId = $ordersEntity->add([
                    'name'              => 'ChoiseQR №' . $choiseQRNumber,
                    'payment_method_id' => $paymentMethodId,
                    'note'              => $description,
                    'ip'                => $_SERVER['REMOTE_ADDR'] ?? '',
                    'lang_id'           => $this->languages->getMainLanguage()->id ?? 0,
                ]);
                $purchasesEntity->add([
                    'order_id'           => $orderId,
                    'product_id'         => 0,
                    'variant_id'         => 0,
                    'units'              => '',
                    'product_name'       => $description,
                    'variant_name'       => '',
                    'sku'                => '',
                    'undiscounted_price' => $amount,
                    'price'              => $amount,
                    'amount'             => 1,
                ]);
                $ordersEntity->updateTotalPrice($orderId);

                $paymentUrl = null;
                try {
                    $paymentUrl = $linkGenerator->generate($ordersEntity->get((int)$orderId), $description);
                } catch (\Exception $e) {
                    $logger->warning('ChoiseQR: ' . $e->getMessage() . '. Order №' . $orderId);
                }

                $id = $choiseQRPaymentsEntity->add([
                    'choiseqr_number'   => $choiseQRNumber,
                    'amount'            => $amount,
                    'order_id'          => $orderId,
                    'payment_method_id' => $paymentMethodId,
                    'payment_url'       => $paymentUrl,
                    'created'           => 'now()',
                ]);

                if ($paymentUrl === null) {
                    $this->postRedirectGet->storeMessageError('link_failed');
                } else {
                    $this->postRedirectGet->storeMessageSuccess('added');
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

        // Створене посилання показуємо окремим блоком
        if ($currentId = $this->request->get('id', 'integer')) {
            $this->design->assign('current_payment', $choiseQRPaymentsEntity->get($currentId));
        }

        $filter = [
            'page'  => max(1, $this->request->get('page', 'integer')),
            'limit' => 20,
        ];
        $keyword = trim((string)$this->request->get('keyword'));
        if ($keyword !== '') {
            $filter['choiseqr_number'] = $keyword;
            $this->design->assign('keyword', $keyword);
        }

        $paymentsCount = $choiseQRPaymentsEntity->count($filter);
        $payments = $choiseQRPaymentsEntity->find($filter);

        // Підтягуємо статус оплати із замовлень
        $orderIds = array_filter(array_map(function ($payment) {
            return (int)$payment->order_id;
        }, $payments));
        $orders = !empty($orderIds) ? $ordersEntity->mappedBy('id')->find(['id' => $orderIds]) : [];
        foreach ($payments as $payment) {
            $payment->order = $orders[$payment->order_id] ?? null;
        }

        /** @var CurrenciesEntity $currenciesEntity */
        $currenciesEntity = $entityFactory->get(CurrenciesEntity::class);
        $this->design->assign('main_currency', $currenciesEntity->getMainCurrency());
        $this->design->assign('payment_methods', $paymentMethods);
        $this->design->assign('payments', $payments);
        $this->design->assign('payments_count', $paymentsCount);
        $this->design->assign('pages_count', ceil($paymentsCount / $filter['limit']));
        $this->design->assign('current_page', $filter['page']);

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
