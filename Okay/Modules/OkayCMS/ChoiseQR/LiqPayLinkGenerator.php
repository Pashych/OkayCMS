<?php


namespace Okay\Modules\OkayCMS\ChoiseQR;


use Okay\Core\EntityFactory;
use Okay\Core\Money;
use Okay\Core\Router;
use Okay\Entities\CurrenciesEntity;
use Okay\Entities\PaymentsEntity;

/**
 * Робота з LiqPay API v3: посилання на оплату, перевірка callback,
 * серверні запити (hold_completion).
 * Ключі беруться зі способу оплати з модулем OkayCMS/LiqPay.
 */
class LiqPayLinkGenerator
{
    const LIQPAY_MODULE = 'OkayCMS/LiqPay';
    const CHECKOUT_URL = 'https://www.liqpay.ua/api/3/checkout';
    const API_URL = 'https://www.liqpay.ua/api/request';

    /** Поточна версія API LiqPay (за документацією - 7) */
    const API_VERSION = 7;

    const ACTION_PAY = 'pay';
    const ACTION_HOLD = 'hold';

    private $entityFactory;
    private $money;

    public function __construct(EntityFactory $entityFactory, Money $money)
    {
        $this->entityFactory = $entityFactory;
        $this->money = $money;
    }

    /**
     * Способи оплати, до яких підключено модуль LiqPay
     */
    public function getLiqPayPaymentMethods()
    {
        /** @var PaymentsEntity $paymentsEntity */
        $paymentsEntity = $this->entityFactory->get(PaymentsEntity::class);
        return $paymentsEntity->find(['module' => self::LIQPAY_MODULE]);
    }

    /**
     * Ключі LiqPay способу оплати
     *
     * @return array [publicKey, privateKey, settings]
     * @throws \Exception
     */
    public function getKeys($paymentMethodId)
    {
        /** @var PaymentsEntity $paymentsEntity */
        $paymentsEntity = $this->entityFactory->get(PaymentsEntity::class);

        $paymentMethod = $paymentsEntity->get((int)$paymentMethodId);
        if (empty($paymentMethod) || $paymentMethod->module !== self::LIQPAY_MODULE) {
            throw new \Exception('Payment method is not LiqPay');
        }

        $settings = $paymentsEntity->getPaymentSettings($paymentMethod->id);
        $publicKey = $settings['liq_pay_public_key'] ?? '';
        $privateKey = $settings['liq_pay_private_key'] ?? '';
        if ($publicKey === '' || $privateKey === '') {
            throw new \Exception('LiqPay keys are not configured');
        }

        return [$publicKey, $privateKey, $settings];
    }

    /**
     * Сума замовлення у валюті способу оплати та код валюти
     */
    public function getOrderAmount($order)
    {
        /** @var PaymentsEntity $paymentsEntity */
        $paymentsEntity = $this->entityFactory->get(PaymentsEntity::class);
        /** @var CurrenciesEntity $currenciesEntity */
        $currenciesEntity = $this->entityFactory->get(CurrenciesEntity::class);

        $paymentMethod = $paymentsEntity->get((int)$order->payment_method_id);
        $currency = $currenciesEntity->get((int)$paymentMethod->currency_id);

        return [
            $this->money->convert($order->total_price, $paymentMethod->currency_id, false, false, 2),
            $currency->code,
        ];
    }

    /**
     * @param object $order замовлення OkayCMS
     * @param string $description опис платежу
     * @param string|null $resultUrl куди LiqPay поверне клієнта після оплати
     * @param int|null $lifetime скільки секунд діє посилання (null - без обмеження)
     * @param string $action pay - одразу списання, hold - блокування коштів
     * @param string|null $serverUrl куди LiqPay надсилає callback
     * @return string
     * @throws \Exception
     */
    public function generate($order, $description, $resultUrl = null, $lifetime = null, $action = self::ACTION_PAY, $serverUrl = null)
    {
        list($publicKey, $privateKey, $settings) = $this->getKeys($order->payment_method_id);
        list($price, $currencyCode) = $this->getOrderAmount($order);

        $data = [
            'version'     => self::API_VERSION,
            'public_key'  => $publicKey,
            'action'      => $action === self::ACTION_HOLD ? self::ACTION_HOLD : self::ACTION_PAY,
            'amount'      => $price,
            'currency'    => $currencyCode,
            'description' => $description,
            'info'        => $description,
            // Формат "{id замовлення}-{випадкове число}"
            'order_id'    => $order->id . '-' . random_int(100000, 999999),
            'result_url'  => $resultUrl ?: Router::generateUrl('order', ['url' => $order->url], true),
            'server_url'  => $serverUrl ?: Router::generateUrl('OkayCMS_LiqPay_callback', [], true),
            'language'    => 'uk',
        ];

        if (!empty($lifetime)) {
            // Формат LiqPay: UTC, "YYYY-MM-DD HH:MM:SS"
            $data['expired_date'] = gmdate('Y-m-d H:i:s', time() + (int)$lifetime);
        }

        $paymentType = $settings['pay_types'] ?? null;
        if (!empty($paymentType) && $paymentType !== 'default') {
            $data['paytypes'] = $paymentType;
        }

        list($encodedData, $signature) = $this->encode($data, $privateKey);

        return self::CHECKOUT_URL . '?' . http_build_query([
            'data'      => $encodedData,
            'signature' => $signature,
        ]);
    }

    /**
     * Серверний запит до LiqPay API (напр. hold_completion)
     *
     * @return object відповідь LiqPay
     * @throws \Exception
     */
    public function apiRequest($paymentMethodId, array $params)
    {
        list($publicKey, $privateKey) = $this->getKeys($paymentMethodId);

        $params = array_merge(['version' => self::API_VERSION, 'public_key' => $publicKey], $params);
        list($encodedData, $signature) = $this->encode($params, $privateKey);

        $ch = curl_init(self::API_URL);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query(['data' => $encodedData, 'signature' => $signature]),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_CONNECTTIMEOUT => 10,
        ]);
        $body = curl_exec($ch);
        $error = curl_error($ch);
        curl_close($ch);

        if ($body === false) {
            throw new \Exception('LiqPay request failed: ' . $error);
        }

        $response = json_decode((string)$body);
        if (!is_object($response)) {
            throw new \Exception('LiqPay returned invalid response');
        }
        return $response;
    }

    /**
     * Перевірка підпису callback від LiqPay
     */
    public function isValidSignature($paymentMethodId, $data, $signature)
    {
        try {
            list(, $privateKey) = $this->getKeys($paymentMethodId);
        } catch (\Exception $e) {
            return false;
        }
        $expected = base64_encode(sha1($privateKey . $data . $privateKey, true));
        return hash_equals($expected, (string)$signature);
    }

    private function encode(array $data, $privateKey)
    {
        $encodedData = base64_encode(json_encode($data));
        $signature = base64_encode(sha1($privateKey . $encodedData . $privateKey, true));
        return [$encodedData, $signature];
    }
}
