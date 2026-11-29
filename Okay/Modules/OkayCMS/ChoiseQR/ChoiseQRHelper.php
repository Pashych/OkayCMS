<?php


namespace Okay\Modules\OkayCMS\ChoiseQR;


use Okay\Core\EntityFactory;
use Okay\Core\Router;
use Okay\Entities\OrderHistoryEntity;
use Okay\Entities\OrdersEntity;
use Okay\Entities\OrderStatusEntity;
use Okay\Entities\PurchasesEntity;
use Okay\Modules\OkayCMS\ChoiseQR\Entities\ChoiseQRPaymentsEntity;

class ChoiseQRHelper
{
    /** Системний ідентифікатор стандартного статусу "Видалений" в OkayCMS */
    const DELETED_ORDER_STATUS_1C = 'to_delete';

    private $entityFactory;

    public function __construct(EntityFactory $entityFactory)
    {
        $this->entityFactory = $entityFactory;
    }

    /**
     * Створює замовлення OkayCMS і запис ChoiseQR. Повертає id запису.
     */
    public function create($choiseQRNumber, $amount, $paymentMethodId, $description, $langId)
    {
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
