<?php


namespace Okay\Modules\OkayCMS\ChoiseQR;


use Okay\Core\EntityFactory;
use Okay\Core\Money;
use Okay\Core\Router;
use Okay\Entities\CurrenciesEntity;
use Okay\Entities\PaymentsEntity;

/**
 * Формує посилання на сторінку оплати LiqPay для замовлення OkayCMS.
 * Використовує ключі та callback модуля OkayCMS/LiqPay, тому оплата
 * автоматично позначає замовлення як оплачене.
 */
class LiqPayLinkGenerator
{
    const LIQPAY_MODULE = 'OkayCMS/LiqPay';
    const CHECKOUT_URL = 'https://www.liqpay.ua/api/3/checkout';

    private $entityFactory;
    private $money;

    public function __construct(EntityFactory $entityFactory, Money $money)
    {
        $this->entityFactory = $entityFactory;
        $this->money = $money;
    }

    /**
     * Способи оплати, до яких підключено модуль LiqPay
     *
     * @return array
     */
    public function getLiqPayPaymentMethods()
    {
        /** @var PaymentsEntity $paymentsEntity */
        $paymentsEntity = $this->entityFactory->get(PaymentsEntity::class);
        return $paymentsEntity->find(['module' => self::LIQPAY_MODULE]);
    }

    /**
     * @param object $order замовлення OkayCMS
     * @param string $description опис платежу
     * @param string|null $resultUrl куди LiqPay поверне клієнта після оплати
     * @param int|null $lifetime скільки секунд діє посилання (null - без обмеження)
     * @return string
     * @throws \Exception
     */
    public function generate($order, $description, $resultUrl = null, $lifetime = null)
    {
        /** @var PaymentsEntity $paymentsEntity */
        $paymentsEntity = $this->entityFactory->get(PaymentsEntity::class);

        /** @var CurrenciesEntity $currenciesEntity */
        $currenciesEntity = $this->entityFactory->get(CurrenciesEntity::class);

        $paymentMethod = $paymentsEntity->get((int)$order->payment_method_id);
        if (empty($paymentMethod) || $paymentMethod->module !== self::LIQPAY_MODULE) {
            throw new \Exception('Payment method is not LiqPay');
        }

        $settings = $paymentsEntity->getPaymentSettings($paymentMethod->id);
        $publicKey = $settings['liq_pay_public_key'] ?? '';
        $privateKey = $settings['liq_pay_private_key'] ?? '';
        if ($publicKey === '' || $privateKey === '') {
            throw new \Exception('LiqPay keys are not configured');
        }

        $paymentCurrency = $currenciesEntity->get((int)$paymentMethod->currency_id);
        $price = $this->money->convert($order->total_price, $paymentMethod->currency_id, false, false, 2);

        $data = [
            'version'     => 3,
            'public_key'  => $publicKey,
            'action'      => 'pay',
            'amount'      => $price,
            'currency'    => $paymentCurrency->code,
            'description' => $description,
            // Формат "{id замовлення}-{випадкове число}" очікує CallbackController модуля LiqPay
            'order_id'    => $order->id . '-' . random_int(100000, 999999),
            'result_url'  => $resultUrl ?: Router::generateUrl('order', ['url' => $order->url], true),
            'server_url'  => Router::generateUrl('OkayCMS_LiqPay_callback', [], true),
        ];

        if (!empty($lifetime)) {
            // Формат LiqPay: UTC, "YYYY-MM-DD HH:MM:SS"
            $data['expired_date'] = gmdate('Y-m-d H:i:s', time() + (int)$lifetime);
        }

        $paymentType = $settings['pay_types'] ?? null;
        if (!empty($paymentType) && $paymentType !== 'default') {
            $data['paytypes'] = $paymentType;
        }

        $encodedData = base64_encode(json_encode($data));
        $signature = base64_encode(sha1($privateKey . $encodedData . $privateKey, true));

        return self::CHECKOUT_URL . '?' . http_build_query([
            'data'      => $encodedData,
            'signature' => $signature,
        ]);
    }
}
