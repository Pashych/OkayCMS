<?php


namespace Okay\Modules\OkayCMS\ChoiseQR\Controllers;


use Okay\Controllers\AbstractController;
use Okay\Core\EntityFactory;
use Okay\Entities\OrdersEntity;
use Okay\Modules\OkayCMS\ChoiseQR\ChoiseQRHelper;
use Okay\Modules\OkayCMS\ChoiseQR\Entities\ChoiseQRPaymentsEntity;
use Okay\Modules\OkayCMS\ChoiseQR\LiqPayLinkGenerator;
use Psr\Log\LoggerInterface;

/**
 * Callback LiqPay для оплат ChoiseQR.
 * На відміну від модуля OkayCMS/LiqPay обробляє і статус hold_wait (кошти заблоковано).
 */
class CallbackController extends AbstractController
{
    public function callback(
        EntityFactory $entityFactory,
        LiqPayLinkGenerator $linkGenerator,
        ChoiseQRHelper $choiseQRHelper,
        LoggerInterface $logger
    ) {
        $this->response->setContentType(RESPONSE_TEXT);

        $data = (string)$this->request->post('data');
        $signature = (string)$this->request->post('signature');
        $paymentData = json_decode(base64_decode($data));

        if (!is_object($paymentData) || empty($paymentData->order_id)) {
            return $this->reply($logger, 'bad data', 400);
        }

        $liqPayOrderId = (string)$paymentData->order_id;
        $orderId = (int)strtok($liqPayOrderId, '-');

        /** @var OrdersEntity $ordersEntity */
        $ordersEntity = $entityFactory->get(OrdersEntity::class);
        $order = $ordersEntity->get($orderId);
        $payment = $choiseQRHelper->findByOrderId($orderId);
        if (empty($order) || empty($payment)) {
            return $this->reply($logger, "order not found. LiqPay order {$liqPayOrderId}", 404);
        }

        if (!$linkGenerator->isValidSignature($order->payment_method_id, $data, $signature)) {
            return $this->reply($logger, "bad sign. Order {$orderId}", 400);
        }

        list($expectedAmount, $currencyCode) = $linkGenerator->getOrderAmount($order);
        if (($paymentData->currency ?? null) !== $currencyCode) {
            return $this->reply($logger, "bad currency. Order {$orderId}", 400);
        }
        if (round((float)($paymentData->amount ?? 0), 2) != round((float)$expectedAmount, 2) || $expectedAmount <= 0) {
            return $this->reply($logger, "incorrect price. Order {$orderId}", 400);
        }

        $status = (string)($paymentData->status ?? '');
        $paymentId = isset($paymentData->payment_id) ? (string)$paymentData->payment_id : null;

        if ($payment->status === ChoiseQRPaymentsEntity::STATUS_DELETED
            && in_array($status, [ChoiseQRPaymentsEntity::LIQPAY_HOLD_WAIT, ChoiseQRPaymentsEntity::LIQPAY_SUCCESS], true)) {
            $logger->warning("ChoiseQR: payment ({$status}) for deleted link. Order {$orderId}, LiqPay order {$liqPayOrderId}");
        }

        switch ($status) {
            case ChoiseQRPaymentsEntity::LIQPAY_HOLD_WAIT:
                $choiseQRHelper->markHeld($payment, $liqPayOrderId, $paymentId);
                break;
            case ChoiseQRPaymentsEntity::LIQPAY_SUCCESS:
                $choiseQRHelper->markPaid($payment, $liqPayOrderId, $paymentId);
                break;
            case 'reversed':
            case 'unhold':
                // Холд знято (зокрема через кабінет LiqPay)
                if ($choiseQRHelper->isHeld($payment)) {
                    $choiseQRHelper->markUnheld($payment, $status);
                    break;
                }
                $choiseQRHelper->markLiqPayStatus($payment, $status, $paymentData->err_description ?? null);
                break;
            default:
                // Проміжні статуси (processing, wait_secure...) і помилки лише фіксуємо.
                // Не перезаписуємо вже отриманий холд чи успішну оплату.
                if (!in_array($payment->liqpay_status, [ChoiseQRPaymentsEntity::LIQPAY_HOLD_WAIT, ChoiseQRPaymentsEntity::LIQPAY_SUCCESS], true)) {
                    $choiseQRHelper->markLiqPayStatus($payment, $status, $paymentData->err_description ?? null);
                }
        }

        $this->response->setContent('OK');
    }

    private function reply(LoggerInterface $logger, $message, $code)
    {
        $logger->warning('ChoiseQR callback: ' . $message);
        $this->response->setContent($message)->setStatusCode($code);
        $this->response->sendContent();
        exit;
    }
}
