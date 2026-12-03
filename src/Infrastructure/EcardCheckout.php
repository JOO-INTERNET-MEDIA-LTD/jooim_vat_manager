<?php

namespace Joobox\VatManager\Infrastructure;

use Cart;
use Context;
use Currency;
use Db;
use Order;
use OrderHistory;
use OrderState;
use Validate;

/** Server-side checks for the locally patched eCard VÚB 1.7.8 module. */
final class EcardCheckout
{
    public const MODULE = 'ecardvub';
    private const ENDPOINTS = ['https://vub.eway2pay.com/fim/est3dgate', 'https://testsecurepay.eway2pay.com/fim/est3dgate'];
    private const REQUIRED_FIELDS = ['clientid', 'oid', 'authcode', 'procreturncode', 'response', 'rnd'];
    private const OPTIONAL_FIELDS = ['mdstatus', 'eci', 'cavv', 'md', 'amount', 'currency', 'returnoid', 'transid', 'hostrefnum'];

    public static function configured(object $gateway): bool
    {
        return ($gateway->version ?? null) === '1.7.8' && ($gateway->ORDER_METHOD ?? null) === 'before'
            && (string) ($gateway->DEBUG ?? '0') === '0' && strtolower((string) ($gateway->HASHALG ?? '')) === 'ver2'
            && ($gateway->STORETYPE ?? null) === '3d_pay_hosting' && ($gateway->TRANTYPE ?? null) === 'Auth'
            && in_array($gateway->PAYURL ?? null, self::ENDPOINTS, true)
            && preg_match('/\A[0-9]{1,20}\z/D', (string) ($gateway->CLIENTID ?? '')) === 1
            && is_string($gateway->PWD ?? null) && $gateway->PWD !== ''
            && self::validState((int) ($gateway->STATUS_AWAITING ?? 0), false) && self::validState((int) ($gateway->STATUS_OK ?? 0), true);
    }

    private static function validState(int $id, bool $paid): bool
    {
        $state = new OrderState($id);
        return Validate::isLoadedObject($state) && !$state->deleted && (bool) $state->paid === $paid
            && (bool) $state->logable === $paid && ($paid || !$state->invoice);
    }

    public static function amount(string $amount): ?string
    {
        // PrestaShop can express the quote using more trailing zeros than the gateway accepts.
        if (!preg_match('/\A[0-9]{1,12}(?:\.[0-9]{1,2}0*)?\z/D', $amount) || (float) $amount <= 0) {
            return null;
        }
        return number_format((float) $amount, 2, '.', '');
    }

    public static function record(Order $order, object $gateway, string $approved, string $nonce, string $numericCurrency): bool
    {
        $decision = self::decision($order);
        $currency = new Currency((int) $order->id_currency);
        if (!self::configured($gateway) || ($decision['payment'] ?? null) !== self::MODULE || isset($decision['ecard'])
            || self::amount($approved) !== $approved || self::amount((string) $decision['amount']) !== $approved
            || (int) $order->current_state !== (int) $gateway->STATUS_AWAITING || !self::orderMatchesAmount($order, $approved)
            || !Validate::isLoadedObject($currency) || (int) $currency->precision !== 2
            || (string) $currency->iso_code_num !== $numericCurrency || !preg_match('/\A[0-9]{3}\z/D', $numericCurrency)
            || !preg_match('/\A[a-f0-9]{20}\z/D', $nonce)) {
            return false;
        }
        $decision['ecard'] = [
            'nonce' => $nonce, 'currency' => $numericCurrency, 'amount' => $approved,
            'merchant' => (string) $gateway->CLIENTID, 'pending' => (int) $gateway->STATUS_AWAITING,
            'paid' => (int) $gateway->STATUS_OK, 'declined' => (int) ($gateway->STATUS_DECLINED ?? 0), 'failed' => (int) ($gateway->STATUS_FAIL ?? 0),
        ];
        return Db::getInstance()->update('jooim_vat_checkout_audit', ['decision' => pSQL(json_encode($decision, JSON_THROW_ON_ERROR))], self::orderScope($order));
    }

    private static function orderScope(Order $order): string
    {
        return 'id_shop = ' . (int) $order->id_shop . ' AND id_cart = ' . (int) $order->id_cart . ' AND id_order = ' . (int) $order->id;
    }

    private static function decision(Order $order): array
    {
        $raw = Db::getInstance()->getValue('SELECT decision FROM `' . _DB_PREFIX_ . 'jooim_vat_checkout_audit` WHERE ' . self::orderScope($order), false);
        return is_string($raw) ? json_decode($raw, true, 16, JSON_THROW_ON_ERROR) : [];
    }

    private static function orderMatchesAmount(Order $order, string $amount): bool
    {
        return (float) $order->total_paid_tax_incl === (float) $amount && (float) $order->total_paid_tax_excl === (float) $amount;
    }

    /** The signed order ID and nonce bind the reply to the request that signed the amount and currency. */
    public static function verifiedResult(array $post, string $key, int $orderId, array $attempt): ?string
    {
        if ($key === '' || count($post) > 160) {
            return null;
        }
        $fields = [];
        foreach ($post as $name => $value) {
            $name = strtolower((string) $name);
            if (isset($fields[$name]) || !is_string($value) || strlen($value) > 8192) {
                return null;
            }
            $fields[$name] = $value;
        }
        $list = strtolower($fields['hashparams'] ?? '');
        if ($list === '' || strlen($list) > 180 || (str_contains($list, ':') && str_contains($list, '|'))) {
            return null;
        }
        $delimiter = str_contains($list, ':') ? ':' : '|';
        $names = explode($delimiter, rtrim($list, $delimiter));
        if (count($names) !== count(array_unique($names)) || array_diff(self::REQUIRED_FIELDS, $names)
            || array_diff($names, self::REQUIRED_FIELDS, self::OPTIONAL_FIELDS)) {
            return null;
        }
        $plain = [];
        foreach ($names as $name) {
            $plain[] = self::escape($fields[$name] ?? '');
        }
        $values = implode('|', $plain);
        $hash = base64_encode(hash('sha512', $values . '|' . self::escape($key), true));
        if (!hash_equals($values, $fields['hashparamsval'] ?? '') || !hash_equals($hash, $fields['hash'] ?? '')
            || ($fields['clientid'] ?? null) !== $attempt['merchant'] || ($fields['oid'] ?? null) !== (string) $orderId
            || (isset($fields['returnoid']) && $fields['returnoid'] !== (string) $orderId)
            || !hash_equals($attempt['nonce'], $fields['rnd'] ?? '') || ($fields['currency'] ?? null) !== $attempt['currency']
            || self::amount($fields['amount'] ?? '') !== $attempt['amount']) {
            return null;
        }
        $code = $fields['procreturncode'] ?? '';
        return match ($fields['response'] ?? '') {
            'Approved' => $code === '00' && ($fields['authcode'] ?? '') !== '' ? 'paid' : null,
            'Declined' => preg_match('/\A[0-9]{2}\z/D', $code) && !in_array($code, ['00', '99'], true) ? 'declined' : null,
            'Error' => $code === '99' ? 'failed' : null,
            default => null,
        };
    }

    private static function escape(string $value): string
    {
        return str_replace(['\\', '|'], ['\\\\', '\\|'], $value);
    }

    /** Return null for an ordinary eCard payment so that the original callback can handle it. */
    public static function handleReturn(int $orderId, object $gateway, Context $context, array $post, string $method): ?int
    {
        $order = new Order($orderId);
        if (!Validate::isLoadedObject($order) || $order->module !== self::MODULE) {
            return null;
        }
        $decision = self::decision($order);
        if (($decision['payment'] ?? null) !== self::MODULE) {
            return null;
        }
        if ($method !== 'POST' || (int) $order->id_shop !== (int) $context->shop->id || !isset($decision['ecard'])) {
            return 400;
        }
        $cart = new Cart((int) $order->id_cart);
        if (!Validate::isLoadedObject($cart) || !EuCheckout::lock($cart)) {
            return 503;
        }
        $order = new Order($orderId);
        $attempt = self::decision($order)['ecard'] ?? null;
        if (!is_array($attempt)) {
            return 409;
        }
        $currency = new Currency((int) $order->id_currency);
        if (!Validate::isLoadedObject($currency) || (string) $currency->iso_code_num !== $attempt['currency']
            || !self::orderMatchesAmount($order, $attempt['amount'])) {
            return 409;
        }
        $result = self::verifiedResult($post, (string) $gateway->PWD, $orderId, $attempt);
        if ($result === null || !self::validState($attempt[$result], $result === 'paid')) {
            return 400;
        }
        $state = (int) $order->current_state;
        if ($state === $attempt[$result]) {
            return 200;
        }
        if ($state !== $attempt['pending']) {
            return 409;
        }
        if ($result === 'paid' && !self::ensurePayment($order, $gateway, $currency, $attempt)) {
            return 503;
        }
        $history = new OrderHistory();
        $history->id_order = $orderId;
        $history->changeIdOrderState($attempt[$result], $order, $result === 'paid');
        return $history->addWithemail() ? 200 : 503;
    }

    private static function ensurePayment(Order $order, object $gateway, Currency $currency, array $attempt): bool
    {
        $reference = 'ecv-' . (int) $order->id . '-' . $attempt['nonce'];
        $existing = false;
        foreach ($order->getOrderPaymentCollection() as $payment) {
            if ($existing || $payment->transaction_id !== $reference || (int) $payment->id_currency !== (int) $currency->id
                || (float) $payment->amount !== (float) $attempt['amount']) {
                return false;
            }
            $existing = true;
        }
        return $existing || $order->addOrderPayment((float) $attempt['amount'], $gateway->displayName, $reference, $currency);
    }
}
