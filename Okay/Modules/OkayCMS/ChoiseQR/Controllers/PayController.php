<?php


namespace Okay\Modules\OkayCMS\ChoiseQR\Controllers;


use Okay\Controllers\AbstractController;
use Okay\Core\EntityFactory;
use Okay\Core\Response;
use Okay\Core\Router;
use Okay\Entities\OrdersEntity;
use Okay\Modules\OkayCMS\ChoiseQR\ChoiseQRHelper;
use Okay\Modules\OkayCMS\ChoiseQR\Entities\ChoiseQRPaymentsEntity;
use Okay\Modules\OkayCMS\ChoiseQR\LiqPayLinkGenerator;
use Psr\Log\LoggerInterface;

/**
 * Постійне посилання для клієнта: перевіряє статус і перенаправляє на LiqPay
 * зі свіжим підписом, що діє обмежений час.
 */
class PayController extends AbstractController
{
    /** Скільки секунд діє сформована сторінка оплати LiqPay */
    const LIQPAY_LINK_LIFETIME = 3600;

    public function pay(
        EntityFactory $entityFactory,
        LiqPayLinkGenerator $linkGenerator,
        ChoiseQRHelper $choiseQRHelper,
        LoggerInterface $logger,
        $token
    ) {
        /** @var ChoiseQRPaymentsEntity $paymentsEntity */
        $paymentsEntity = $entityFactory->get(ChoiseQRPaymentsEntity::class);
        /** @var OrdersEntity $ordersEntity */
        $ordersEntity = $entityFactory->get(OrdersEntity::class);

        $payment = $paymentsEntity->findOne(['token' => (string)$token]);
        $order = !empty($payment) ? $ordersEntity->get((int)$payment->order_id) : null;

        if (empty($payment) || empty($order)) {
            return false; // 404
        }

        $state = 'pay';
        if ($order->paid) {
            $state = 'paid';
        } elseif ($choiseQRHelper->isHeld($payment)) {
            // Кошти вже заблоковано - повторна оплата не потрібна
            $state = 'held';
        } elseif ($payment->status === ChoiseQRPaymentsEntity::STATUS_DELETED) {
            $state = 'deleted';
        } elseif ($this->request->get('return')) {
            // Клієнт повернувся з LiqPay, а підтвердження ще не надійшло
            $state = 'processing';
        } else {
            try {
                $resultUrl = $choiseQRHelper->getPayUrl($payment) . '?return=1';
                $action = $payment->payment_mode === ChoiseQRPaymentsEntity::MODE_PAY
                    ? LiqPayLinkGenerator::ACTION_PAY
                    : LiqPayLinkGenerator::ACTION_HOLD;
                $url = $linkGenerator->generate(
                    $order,
                    $choiseQRHelper->getDescription($payment->choiseqr_number),
                    $resultUrl,
                    self::LIQPAY_LINK_LIFETIME,
                    $action,
                    Router::generateUrl('OkayCMS_ChoiseQR_callback', [], true)
                );
                Response::redirectTo($url);
                exit;
            } catch (\Exception $e) {
                $logger->warning('ChoiseQR: ' . $e->getMessage() . '. Order №' . $order->id);
                $state = 'error';
            }
        }

        $this->design->assign('choiseqr_payment', $payment);
        $this->design->assign('choiseqr_state', $state);
        $this->design->assign('meta_title', 'ChoiseQR №' . $payment->choiseqr_number);
        $this->design->assign('noindex_nofollow', true);
        $this->response->setContent('choiseqr_pay.tpl');
    }
}
