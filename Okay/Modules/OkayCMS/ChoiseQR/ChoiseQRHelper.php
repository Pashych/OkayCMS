<?php


namespace Okay\Modules\OkayCMS\ChoiseQR;


use Okay\Core\EntityFactory;
use Okay\Core\Notify;
use Okay\Core\Router;
use Okay\Core\Settings;
use Okay\Entities\OrderHistoryEntity;
use Okay\Entities\OrdersEntity;
use Okay\Entities\OrderStatusEntity;
use Okay\Entities\PurchasesEntity;
use Okay\Modules\OkayCMS\ChoiseQR\Entities\ChoiseQRPaymentsEntity;

class ChoiseQRHelper
{
    /** Системний ідентифікатор стандартного статусу "Видалений" в OkayCMS */
    const DELETED_ORDER_STATUS_1C = 'to_delete';

    /** Призначення платежу (LiqPay description та info), позиція і примітка замовлення */
    const DESCRIPTION_TEMPLATE = 'Оплата за замовлення ChoiseQR №%s';

    /**
     * Дія LiqPay API для зняття холду (розблокування коштів без списання).
     * Звірте з документацією LiqPay; за потреби змініть тут.
     */
    const LIQPAY_UNHOLD_ACTION = 'refund';

    /** Статуси LiqPay, які означають, що холд знято */
    const LIQPAY_UNHOLD_STATUSES = ['reversed', 'unhold'];

    /** Налаштування модуля: режим оплати pay|hold */
    const SETTING_PAYMENT_MODE = 'okaycms__choiseqr__payment_mode';

    private $entityFactory;
    private $settings;
    private $linkGenerator;
    private $notify;

    public function __construct(EntityFactory $entityFactory, Settings $settings, LiqPayLinkGenerator $linkGenerator, Notify $notify)
    {
        $this->entityFactory = $entityFactory;
        $this->settings = $settings;
        $this->linkGenerator = $linkGenerator;
        $this->notify = $notify;
    }

    /**
     * Режим оплати з налаштувань модуля. За замовчуванням - холд.
     */
    public function getDescription($choiseQRNumber)
    {
        return sprintf(self::DESCRIPTION_TEMPLATE, $choiseQRNumber);
    }

    public function getPaymentMode()
    {
        $mode = $this->settings->get(self::SETTING_PAYMENT_MODE);
        return $mode === ChoiseQRPaymentsEntity::MODE_PAY ? ChoiseQRPaymentsEntity::MODE_PAY : ChoiseQRPaymentsEntity::MODE_HOLD;
    }

    public function setPaymentMode($mode)
    {
        $mode = $mode === ChoiseQRPaymentsEntity::MODE_PAY ? ChoiseQRPaymentsEntity::MODE_PAY : ChoiseQRPaymentsEntity::MODE_HOLD;
        $this->settings->update(self::SETTING_PAYMENT_MODE, $mode);
    }

    public function findByOrderId($orderId)
    {
        /** @var ChoiseQRPaymentsEntity $paymentsEntity */
        $paymentsEntity = $this->entityFactory->get(ChoiseQRPaymentsEntity::class);
        return $paymentsEntity->findOne(['order_id' => (int)$orderId]);
    }

    /**
     * Чи заблоковані зараз кошти (холд очікує підтвердження)
     */
    public function isHeld($payment)
    {
        return !empty($payment) && $payment->liqpay_status === ChoiseQRPaymentsEntity::LIQPAY_HOLD_WAIT;
    }

    /**
     * Повідомлення для блоку на сторінці замовлення (одноразове)
     */
    public function setFlash($type, $text)
    {
        $_SESSION['okaycms__choiseqr__flash'] = ['type' => $type, 'text' => $text];
    }

    public function pullFlash()
    {
        $flash = $_SESSION['okaycms__choiseqr__flash'] ?? null;
        unset($_SESSION['okaycms__choiseqr__flash']);
        return $flash;
    }

    /**
     * LiqPay заблокував кошти (статус hold_wait)
     */
    public function markHeld($payment, $liqPayOrderId, $liqPayPaymentId)
    {
        /** @var ChoiseQRPaymentsEntity $paymentsEntity */
        $paymentsEntity = $this->entityFactory->get(ChoiseQRPaymentsEntity::class);

        if ($this->isHeld($payment)) {
            return;
        }
        $paymentsEntity->update((int)$payment->id, [
            'liqpay_status'     => ChoiseQRPaymentsEntity::LIQPAY_HOLD_WAIT,
            'liqpay_order_id'   => $liqPayOrderId,
            'liqpay_payment_id' => $liqPayPaymentId,
            'liqpay_error'      => null,
            'held_date'         => 'now()',
        ]);
        $this->addHistory($payment->order_id, null, 'ChoiseQR №' . $payment->choiseqr_number . ': кошти заблоковано в LiqPay (холд), очікує підтвердження списання');
    }

    /**
     * Кошти списано (статус success): замовлення стає оплаченим
     */
    public function markPaid($payment, $liqPayOrderId, $liqPayPaymentId, $managerId = null)
    {
        /** @var ChoiseQRPaymentsEntity $paymentsEntity */
        $paymentsEntity = $this->entityFactory->get(ChoiseQRPaymentsEntity::class);
        /** @var OrdersEntity $ordersEntity */
        $ordersEntity = $this->entityFactory->get(OrdersEntity::class);

        $order = $ordersEntity->get((int)$payment->order_id);
        $paymentsEntity->update((int)$payment->id, [
            'liqpay_status'     => ChoiseQRPaymentsEntity::LIQPAY_SUCCESS,
            'liqpay_order_id'   => $liqPayOrderId ?: $payment->liqpay_order_id,
            'liqpay_payment_id' => $liqPayPaymentId ?: $payment->liqpay_payment_id,
            'liqpay_error'      => null,
            'completed_date'    => 'now()',
        ]);

        if (empty($order) || $order->paid) {
            return;
        }

        $ordersEntity->update((int)$order->id, ['paid' => 1]);
        $this->addHistory($order->id, $managerId, 'ChoiseQR №' . $payment->choiseqr_number . ': кошти списано в LiqPay, замовлення оплачено');
        $this->notify->emailOrderAdmin((int)$order->id);
        $ordersEntity->close((int)$order->id);
    }

    /**
     * Запис помилки/іншого статусу від LiqPay
     */
    public function markLiqPayStatus($payment, $status, $error = null)
    {
        /** @var ChoiseQRPaymentsEntity $paymentsEntity */
        $paymentsEntity = $this->entityFactory->get(ChoiseQRPaymentsEntity::class);
        $paymentsEntity->update((int)$payment->id, [
            'liqpay_status' => mb_substr((string)$status, 0, 32),
            'liqpay_error'  => $error !== null ? mb_substr((string)$error, 0, 255) : null,
        ]);
    }

    /**
     * Підтвердження списання заблокованих коштів (LiqPay hold_completion).
     * Повертає null при успіху або текст помилки.
     */
    public function completeHold($payment, $manager)
    {
        /** @var ChoiseQRPaymentsEntity $paymentsEntity */
        $paymentsEntity = $this->entityFactory->get(ChoiseQRPaymentsEntity::class);
        /** @var OrdersEntity $ordersEntity */
        $ordersEntity = $this->entityFactory->get(OrdersEntity::class);

        if (empty($payment)) {
            return 'not_found';
        }
        $order = $ordersEntity->get((int)$payment->order_id);
        if (empty($order)) {
            return 'not_found';
        }
        if ($order->paid) {
            return 'already_paid';
        }
        if (!$this->isHeld($payment) || empty($payment->liqpay_order_id)) {
            return 'not_held';
        }

        try {
            $response = $this->linkGenerator->apiRequest($order->payment_method_id, [
                'action'   => 'hold_completion',
                'order_id' => $payment->liqpay_order_id,
            ]);
        } catch (\Exception $e) {
            $paymentsEntity->update((int)$payment->id, ['liqpay_error' => mb_substr($e->getMessage(), 0, 255)]);
            return $e->getMessage();
        }

        if (($response->status ?? null) === ChoiseQRPaymentsEntity::LIQPAY_SUCCESS) {
            $this->markPaid($payment, $payment->liqpay_order_id, $response->payment_id ?? null, $manager->id ?? null);
            return null;
        }

        $error = $response->err_description ?? ($response->err_code ?? ($response->status ?? 'unknown error'));
        $paymentsEntity->update((int)$payment->id, ['liqpay_error' => mb_substr((string)$error, 0, 255)]);
        return (string)$error;
    }

    /**
     * Зняття холду: кошти розблоковуються на картці клієнта, нічого не списується.
     * Повертає null при успіху або код/текст помилки.
     */
    public function cancelHold($payment, $manager)
    {
        /** @var ChoiseQRPaymentsEntity $paymentsEntity */
        $paymentsEntity = $this->entityFactory->get(ChoiseQRPaymentsEntity::class);
        /** @var OrdersEntity $ordersEntity */
        $ordersEntity = $this->entityFactory->get(OrdersEntity::class);

        if (empty($payment)) {
            return 'not_found';
        }
        $order = $ordersEntity->get((int)$payment->order_id);
        if (empty($order)) {
            return 'not_found';
        }
        if ($order->paid) {
            return 'already_paid';
        }
        if (!$this->isHeld($payment) || empty($payment->liqpay_order_id)) {
            return 'not_held';
        }

        try {
            $response = $this->linkGenerator->apiRequest($order->payment_method_id, [
                'action'   => self::LIQPAY_UNHOLD_ACTION,
                'order_id' => $payment->liqpay_order_id,
            ]);
        } catch (\Exception $e) {
            $paymentsEntity->update((int)$payment->id, ['liqpay_error' => mb_substr($e->getMessage(), 0, 255)]);
            return $e->getMessage();
        }

        $status = (string)($response->status ?? '');
        if (in_array($status, self::LIQPAY_UNHOLD_STATUSES, true)) {
            $deleteError = $this->markUnheld($payment, $status, $manager);
            // Холд знято, але посилання не вдалося видалити (напр. немає статусу "Видалений")
            return $deleteError === null ? null : 'unheld_not_deleted';
        }

        $error = $response->err_description ?? ($response->err_code ?? ($status !== '' ? $status : 'unknown error'));
        $paymentsEntity->update((int)$payment->id, ['liqpay_error' => mb_substr((string)$error, 0, 255)]);
        return (string)$error;
    }

    /**
     * Холд знято (за запитом з адмінки або callback від LiqPay).
     * Після зняття холду посилання автоматично видаляється.
     * Повертає null або код помилки видалення.
     *
     * @param object|null $manager менеджер; null - дія з боку LiqPay
     */
    public function markUnheld($payment, $status, $manager = null)
    {
        /** @var ChoiseQRPaymentsEntity $paymentsEntity */
        $paymentsEntity = $this->entityFactory->get(ChoiseQRPaymentsEntity::class);

        if (!$this->isHeld($payment)) {
            return null;
        }
        $paymentsEntity->update((int)$payment->id, [
            'liqpay_status' => mb_substr((string)$status, 0, 32),
            'liqpay_error'  => null,
        ]);
        $this->addHistory($payment->order_id, $manager->id ?? null, 'ChoiseQR №' . $payment->choiseqr_number . ': холд знято, кошти розблоковано на картці клієнта');

        if ($payment->status === ChoiseQRPaymentsEntity::STATUS_DELETED) {
            return null;
        }
        if (empty($manager)) {
            $manager = (object)['id' => null, 'login' => 'LiqPay'];
        }
        return $this->delete($payment->id, $manager);
    }

    private function addHistory($orderId, $managerId, $text)
    {
        /** @var OrderHistoryEntity $orderHistoryEntity */
        $orderHistoryEntity = $this->entityFactory->get(OrderHistoryEntity::class);
        /** @var OrdersEntity $ordersEntity */
        $ordersEntity = $this->entityFactory->get(OrdersEntity::class);
        $order = $ordersEntity->get((int)$orderId);
        $orderHistoryEntity->add([
            'order_id'      => (int)$orderId,
            'manager_id'    => $managerId,
            'new_status_id' => $order->status_id ?? null,
            'date'          => 'now()',
            'text'          => $text,
        ]);
    }

    /**
     * Створює замовлення OkayCMS і запис ChoiseQR. Повертає id запису.
     */
    public function create($choiseQRNumber, $amount, $paymentMethodId, $langId)
    {
        $description = $this->getDescription($choiseQRNumber);

        /** @var OrdersEntity $ordersEntity */
        $ordersEntity = $this->entityFactory->get(OrdersEntity::class);
        /** @var PurchasesEntity $purchasesEntity */
        $purchasesEntity = $this->entityFactory->get(PurchasesEntity::class);
        /** @var ChoiseQRPaymentsEntity $paymentsEntity */
        $paymentsEntity = $this->entityFactory->get(ChoiseQRPaymentsEntity::class);

        $orderId = $ordersEntity->add([
            'name'              => 'ChoiseQR №' . $choiseQRNumber,
            'payment_method_id' => $paymentMethodId,
            'note'              => $description,
            'ip'                => $_SERVER['REMOTE_ADDR'] ?? '',
            'lang_id'           => (int)$langId,
        ]);

        // Одна позиція на всю суму, без прив'язки до товару
        $purchasesEntity->add([
            'order_id'           => $orderId,
            'product_id'         => 0,
            'variant_id'         => 0,
            'product_name'       => $description,
            'variant_name'       => '',
            'sku'                => '',
            'units'              => '',
            'undiscounted_price' => $amount,
            'price'              => $amount,
            'amount'             => 1,
        ]);
        $ordersEntity->updateTotalPrice($orderId);

        return $paymentsEntity->add([
            'token'             => bin2hex(random_bytes(16)),
            'choiseqr_number'   => $choiseQRNumber,
            'amount'            => $amount,
            'order_id'          => $orderId,
            'payment_method_id' => $paymentMethodId,
            'status'            => ChoiseQRPaymentsEntity::STATUS_ACTIVE,
            'payment_mode'      => $this->getPaymentMode(),
            'created'           => 'now()',
        ]);
    }

    /**
     * Чи є вже активний (не видалений) запис з таким номером ChoiseQR
     */
    public function hasActive($choiseQRNumber)
    {
        /** @var ChoiseQRPaymentsEntity $paymentsEntity */
        $paymentsEntity = $this->entityFactory->get(ChoiseQRPaymentsEntity::class);
        return $paymentsEntity->count([
            'choiseqr_number' => $choiseQRNumber,
            'status'          => ChoiseQRPaymentsEntity::STATUS_ACTIVE,
        ]) > 0;
    }

    /**
     * Стандартний статус замовлення "Видалений"
     */
    public function getDeletedOrderStatus()
    {
        /** @var OrderStatusEntity $orderStatusEntity */
        $orderStatusEntity = $this->entityFactory->get(OrderStatusEntity::class);
        return $orderStatusEntity->findOne(['status_1c' => self::DELETED_ORDER_STATUS_1C]);
    }

    /**
     * Позначає запис і замовлення як видалені.
     * Повертає null при успіху або код помилки.
     */
    public function delete($id, $manager)
    {
        /** @var ChoiseQRPaymentsEntity $paymentsEntity */
        $paymentsEntity = $this->entityFactory->get(ChoiseQRPaymentsEntity::class);
        /** @var OrdersEntity $ordersEntity */
        $ordersEntity = $this->entityFactory->get(OrdersEntity::class);
        /** @var OrderHistoryEntity $orderHistoryEntity */
        $orderHistoryEntity = $this->entityFactory->get(OrderHistoryEntity::class);

        $payment = $paymentsEntity->get((int)$id);
        if (empty($payment)) {
            return 'not_found';
        }
        if ($payment->status === ChoiseQRPaymentsEntity::STATUS_DELETED) {
            return 'already_deleted';
        }

        $order = $ordersEntity->get((int)$payment->order_id);
        if (!empty($order) && $order->paid) {
            return 'paid_cannot_delete';
        }
        if ($this->isHeld($payment)) {
            // Кошти клієнта заблоковані - спершу потрібно завершити або скасувати холд в LiqPay
            return 'held_cannot_delete';
        }

        if (!empty($order)) {
            $deletedStatus = $this->getDeletedOrderStatus();
            if (empty($deletedStatus)) {
                return 'no_deleted_status';
            }

            if ((int)$order->status_id !== (int)$deletedStatus->id) {
                // Якщо замовлення було закрите (товар списаний) - повертаємо залишки
                if ($order->closed && !$deletedStatus->is_close) {
                    $ordersEntity->open((int)$order->id);
                }
                $ordersEntity->update((int)$order->id, ['status_id' => $deletedStatus->id]);
                $orderHistoryEntity->add([
                    'order_id'      => $order->id,
                    'manager_id'    => $manager->id ?? null,
                    'new_status_id' => $deletedStatus->id,
                    'date'          => 'now()',
                    'text'          => 'ChoiseQR №' . $payment->choiseqr_number . ': посилання на оплату видалено',
                ]);
            }
        }

        $paymentsEntity->update((int)$payment->id, [
            'status'       => ChoiseQRPaymentsEntity::STATUS_DELETED,
            'deleted_date' => 'now()',
            'deleted_by'   => $manager->login ?? null,
        ]);

        return null;
    }

    /**
     * Список записів з підтягнутими замовленнями
     */
    public function getList($status, $page, $limit, $keyword = '')
    {
        /** @var ChoiseQRPaymentsEntity $paymentsEntity */
        $paymentsEntity = $this->entityFactory->get(ChoiseQRPaymentsEntity::class);
        /** @var OrdersEntity $ordersEntity */
        $ordersEntity = $this->entityFactory->get(OrdersEntity::class);

        $filter = [
            'status' => $status,
            'page'   => max(1, (int)$page),
            'limit'  => $limit,
        ];
        if ($keyword !== '') {
            $filter['choiseqr_number'] = $keyword;
        }

        $count = $paymentsEntity->count($filter);
        $payments = $paymentsEntity->find($filter);

        $orderIds = array_filter(array_map(function ($payment) {
            return (int)$payment->order_id;
        }, $payments));
        $orders = !empty($orderIds) ? $ordersEntity->mappedBy('id')->find(['id' => $orderIds]) : [];
        foreach ($payments as $payment) {
            $payment->order = $orders[$payment->order_id] ?? null;
            $payment->payment_url = $this->getPayUrl($payment);
        }

        return [$payments, $count];
    }

    /**
     * Постійне посилання для клієнта. Воно веде на сайт, який перевіряє статус
     * і лише потім перенаправляє на LiqPay.
     */
    public function getPayUrl($payment)
    {
        return Router::generateUrl('OkayCMS_ChoiseQR_pay', ['token' => $payment->token], true);
    }
}
