<?php

namespace Joobox\VatManager\Infrastructure;

use Address;
use AddressChecksum;
use Cache;
use Carrier;
use Cart;
use CartChecksum;
use Configuration;
use Context;
use Country;
use Db;
use Hook;
use InvalidArgumentException;
use Joobox\VatManager\Domain\EuVatTerritory;
use Module;
use Product;
use Shop;
use TaxManagerFactory;
use Tools;

/** Intra-Community business checkout for goods shipped from a single warehouse. */
final class EuCheckout
{
    public const CONFIG = 'JOOIM_VAT_EU_CHECKOUT';
    public const QUOTE = 'jooim_vat_quote';
    private const CHECK_COOKIE = 'jooim_vat_check';
    private const BUYER_TTL = 900;
    private const SELLER_TTL = 2592000;
    private const QUOTE_TTL = 600;
    public const WIRE = 'ps_wirepayment';
    public const CHEQUE = 'ps_checkpayment';
    public const NATIVE_COD = 'ps_cashondelivery';
    public const COD = 'jooim_cash_on_delivery';

    public static function settings(int $shop, int $group): array
    {
        $defaults = ['profile' => 0, 'revision' => 0, 'carrier' => 0, 'enabled' => false, 'confirmed' => false, 'payments' => [self::WIRE]];
        $scope = Shop::isFeatureActive() ? [$group, $shop] : [null, null];
        // Never inherit a profile or dispatch confirmation from another shop.
        $stored = Configuration::get(self::CONFIG, null, ...$scope);
        if (!Configuration::hasKey(self::CONFIG, null, ...$scope)) {
            return $defaults;
        }
        $value = json_decode((string) $stored, true);
        foreach (['profile', 'revision', 'carrier'] as $key) {
            if (!is_int($value[$key] ?? null) || $value[$key] <= 0) {
                return $defaults;
            }
        }
        // Older configurations with all three IDs set were saved only after successful activation.
        $status = array_intersect_key($value, ['enabled' => true, 'confirmed' => true]);
        if (!$status) {
            $value += ['enabled' => true, 'confirmed' => true];
        }
        if (!is_bool($value['enabled'] ?? null) || !is_bool($value['confirmed'] ?? null)) {
            return $defaults;
        }
        $value['enabled'] = $value['enabled'] && $value['confirmed'];
        $value['payments'] = self::paymentNames($value['payments'] ?? [self::WIRE]);
        return array_intersect_key($value, $defaults);
    }

    public static function save(int $shop, int $group, array $settings): bool
    {
        $scope = Shop::isFeatureActive() ? [$group, $shop] : [null, null];
        return Configuration::updateValue(self::CONFIG, json_encode($settings, JSON_THROW_ON_ERROR), false, ...$scope);
    }

    public static function sellerEligible(array $profile, int $now): bool
    {
        return self::sellerIssue($profile, $now) === null;
    }

    public static function sellerIssue(array $profile, int $now): ?string
    {
        $warehouses = $profile['warehouses'];
        $registration = self::sellerRegistration($profile);
        $verified = $registration['check']['checkedAt'] ?? 0;
        return match (true) {
            $profile['legalName'] === '' => 'seller_name',
            $warehouses === [] => 'no_warehouse',
            count($warehouses) > 1 => 'multiple_warehouses',
            MerchantProfile::dispatchTerritory($warehouses) === null => 'warehouse_country',
            $registration === null => 'seller_registration',
            ($registration['check']['status'] ?? '') !== 'confirmed' => 'seller_unverified',
            $verified > $now || $verified <= $now - self::SELLER_TTL => 'seller_verification_expired',
            default => null,
        };
    }

    private static function sellerRegistration(array $profile): ?array
    {
        $territory = MerchantProfile::dispatchTerritory($profile['warehouses']);
        if ($territory === null) {
            return null;
        }
        $country = $territory === 'GB-NIR' ? 'XI' : $territory;
        if ($profile['dispatchVatNumber'] !== '') {
            return ['number' => $profile['dispatchVatNumber'], 'check' => $profile['dispatchVatCheck']];
        }
        $identity = MerchantVatRegistry::identify($profile['seatCountry'], $profile['vatNumber']);
        $issuer = $country === 'GR' ? 'EL' : $country;
        return $identity['provider'] === 'vies' && $identity['issuer'] === $issuer
            ? ['number' => $identity['number'], 'check' => $profile['vatCheck']] : null;
    }

    /** Billing and delivery must be in the buyer's VAT territory. */
    public static function buyerVat(string $billing, string $delivery, string $company, string $vat, ?string $origin = null): ?string
    {
        if ($billing === $origin || $billing !== $delivery || trim($company) === '' || strlen($vat) > 40) {
            return null;
        }
        $country = $billing === 'GB-NIR' ? 'XI' : $billing;
        try {
            $identity = MerchantVatRegistry::identify($country, $vat);
        } catch (InvalidArgumentException $error) {
            return null;
        }
        return $identity['provider'] === 'vies' && !in_array($billing, ['GB', 'XI'], true) ? $identity['number'] : null;
    }

    public static function carriers(int $language): array
    {
        $choices = [];
        foreach (Carrier::getCarriers($language, true, false, false, null, Carrier::PS_CARRIERS_ONLY) as $carrier) {
            if (!(bool) $carrier['is_module'] && !(bool) $carrier['shipping_external'] && (int) $carrier['id_reference'] > 0) {
                $choices[(int) $carrier['id_reference']] = $carrier['name'];
            }
        }
        asort($choices, SORT_NATURAL | SORT_FLAG_CASE);
        return $choices;
    }

    public static function schema(): string
    {
        return 'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'jooim_vat_checkout_audit` (
            id_cart INT UNSIGNED NOT NULL, id_shop INT UNSIGNED NOT NULL, id_order INT UNSIGNED NULL, decision TEXT NOT NULL,
            PRIMARY KEY (id_shop, id_cart)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';
    }

    public static function paymentNames(mixed $names): array
    {
        if (!is_array($names) || !array_is_list($names) || count($names) > 100) {
            return [];
        }
        foreach ($names as $name) {
            if (!is_string($name) || !preg_match('/\A[a-z0-9_]{1,64}\z/D', $name)) {
                return [];
            }
        }
        $unique = array_values(array_unique($names));
        sort($unique, SORT_STRING);
        return $unique;
    }

    /** List current-shop payment modules and identify those that can confirm a VAT quote. */
    public static function paymentChoices(int $shop, int $group): array
    {
        $choices = [];
        $hook = Hook::getIdByName('paymentOptions');
        foreach (($hook ? Hook::getModulesFromHook($hook) : []) ?: [] as $row) {
            $name = $row['name'];
            if (!Module::isEnabled($name) || !($module = Module::getInstanceByName($name))) {
                continue;
            }
            $choices[$name] = [
                'label' => $module->displayName ?? $name,
                'entry' => self::paymentEntry($module, $name, $shop, $group),
                'module' => $module,
            ];
        }
        uasort($choices, static fn (array $a, array $b) => strnatcasecmp($a['label'], $b['label']));
        return $choices;
    }

    private static function paymentEntry(object $module, string $name, int $shop, int $group): ?string
    {
        if ($name === self::WIRE) {
            return (int) Configuration::get('PS_OS_BANKWIRE', null, $group, $shop) > 0 ? 'validation' : null;
        }
        if (in_array($name, [self::CHEQUE, self::NATIVE_COD], true)) {
            return self::nativeOfflineReady($module, $name, $shop, $group) ? 'validation' : null;
        }
        if (!is_callable([$module, 'jooimVatCheckoutController']) || !is_callable([$module, 'supportsJooimVatCheckout'])
            || ($name === self::COD && !is_callable([$module, 'jooimVatCodQuoteAvailable']))) {
            return null;
        }
        try {
            $entry = $module->jooimVatCheckoutController($name === self::COD ? 2 : 1);
            if ($name === EcardCheckout::MODULE && !EcardCheckout::configured($module)) {
                return null;
            }
            return is_string($entry) && preg_match('/\A[a-z0-9_]{1,64}\z/D', $entry) ? $entry : null;
        } catch (\Throwable $error) {
            return null;
        }
    }

    /** Reviewed offline controllers create the native order from the current cart without an external capture. */
    private static function nativeOfflineReady(object $module, string $name, int $shop, int $group): bool
    {
        $version = $module->version ?? '';
        if ($name === self::CHEQUE) {
            // Older versions use the displayPrice method removed from the PrestaShop 9 core.
            $supported = in_array($version, ['2.0.6', '2.1.0'], true)
                || (version_compare(_PS_VERSION_, '9.0.0', '<')
                    && in_array($version, ['2.0.0', '2.0.1', '2.0.2', '2.0.3', '2.0.4', '2.0.5'], true));
            $stateId = Configuration::get('PS_OS_CHEQUE', null, $group, $shop);
        } else {
            $supported = in_array($version, ['2.0.0', '2.0.1'], true)
                || ($version === '3.0.0' && version_compare(_PS_VERSION_, '8.2.0', '>='));
            $stateId = Configuration::getGlobalValue('PS_OS_COD_VALIDATION');
        }
        if (!$supported || (int) $stateId < 1) {
            return false;
        }
        $state = new \OrderState((int) $stateId);
        return \Validate::isLoadedObject($state) && !$state->deleted && !$state->paid;
    }

    public static function paymentIssue(array $names, array $choices): ?string
    {
        if (!$names) {
            return 'choose_payment';
        }
        foreach ($names as $name) {
            if (!isset($choices[$name]['entry'])) {
                return 'payment_unavailable';
            }
        }
        return null;
    }

    public static function paymentForController($controller, array $payments): ?string
    {
        if (!$controller instanceof \ModuleFrontController) {
            return null;
        }
        $name = $controller->module->name ?? '';
        $entry = $payments[$name] ?? null;
        return $entry !== null && strcasecmp(get_class($controller), $name . $entry . 'ModuleFrontController') === 0 ? $name : null;
    }

    private static function eligiblePayments(Cart $cart, array $names, array $choices): array
    {
        $available = array_column(Module::getPaymentModules() ?: [], 'name');
        $payments = [];
        foreach ($names as $name) {
            $choice = $choices[$name] ?? [];
            if (!isset($choice['entry']) || !in_array($name, $available, true)) {
                continue;
            }
            $module = $choice['module'];
            try {
                $eligible = match ($name) {
                    self::WIRE, self::CHEQUE => $module->checkCurrency($cart),
                    self::NATIVE_COD => !$cart->isVirtualCart(),
                    default => $module->supportsJooimVatCheckout($cart),
                };
                if ($eligible === true) {
                    $payments[$name] = $choice['entry'];
                }
            } catch (\Throwable $error) {
                continue;
            }
        }
        return $payments;
    }

    /** The licensed eCard module starts the native pending-order flow with a fixed local parameter. */
    public static function paymentParameters(string $payment): array
    {
        return $payment === EcardCheckout::MODULE ? ['process' => 'pay'] : [];
    }

    /** COD amount limits depend on the actual tax treatment of the merchandise. */
    public static function paymentOptionsAtCurrentTax(Cart $cart, array $payments): array
    {
        if (isset($payments[self::COD])) {
            $module = Module::getInstanceByName(self::COD);
            if (!$module || !is_callable([$module, 'jooimVatCodQuoteAvailable']) || !$module->jooimVatCodQuoteAvailable($cart)) {
                unset($payments[self::COD]);
            }
        }
        if (isset($payments[EcardCheckout::MODULE]) && EcardCheckout::amount(self::payable($cart) ?? '') === null) {
            unset($payments[EcardCheckout::MODULE]);
        }
        return $payments;
    }

    public static function cartMatches(Cart $cart, array $route): bool
    {
        return (int) $cart->id === $route['cart'] && (int) $cart->id_shop === $route['shop']
            && (int) $cart->id_customer === $route['customer'] && (int) $cart->id_currency === $route['currency']
            && (int) $cart->id_address_delivery === $route['deliveryAddress'] && (int) $cart->id_address_invoice === $route['invoiceAddress']
            && (int) $cart->id_carrier === $route['carrier'];
    }

    public static function savedSession(Cart $cart): array
    {
        $raw = Db::getInstance()->getValue('SELECT checkout_session_data FROM `' . _DB_PREFIX_ . 'cart` WHERE id_cart = ' . (int) $cart->id, false);
        $saved = json_decode((string) $raw, true);
        return is_array($saved) ? $saved : [];
    }

    public static function shippingConfirmed(array $steps): bool
    {
        return ($steps['checkout-addresses-step']['step_is_complete'] ?? false) === true
            && ($steps['checkout-delivery-step']['step_is_complete'] ?? false) === true;
    }

    public static function checksum(Cart $cart): string
    {
        return (new CartChecksum(new AddressChecksum()))->generateChecksum($cart);
    }

    public static function resetPrices(Cart $cart): void
    {
        TaxManagerFactory::resetStaticCache();
        Product::flushPriceCache();
        Cart::resetStaticCache();
        Cache::clean('getPackageShippingCost_*');
        Cache::clean('getCartRules_*');
        Cache::clean('presentedCart_*');
        $cart->getProducts(true);
    }

    public static function route(Context $context, ?string &$issue = null): ?array
    {
        $issue = 'unsupported_cart';
        $cart = $context->cart;
        $shop = (int) ($context->shop->id ?? 0);
        $customer = (int) ($context->customer->id ?? 0);
        if (!$cart instanceof Cart || !$cart->id || !$shop || !$customer || (int) $cart->id_shop !== $shop
            || (int) $cart->id_customer !== $customer || !$cart->id_address_invoice || !$cart->id_address_delivery
            || (int) $cart->id_currency !== (int) ($context->currency->id ?? 0) || $cart->OrderExists()) {
            return null;
        }
        $group = (int) $context->shop->id_shop_group;
        $settings = self::settings($shop, $group);
        if (!$settings['enabled'] || $cart->gift) {
            return null;
        }
        $issue = self::shopIssue($shop, $group);
        if ($issue !== null) {
            return null;
        }
        $record = Db::getInstance()->getRow('SELECT revision, profile FROM `' . _DB_PREFIX_ . 'jooim_vat_profile` WHERE id_shop = '
            . $shop . ' AND id_profile = ' . $settings['profile'], false);
        if (!$record || (int) $record['revision'] !== $settings['revision']) {
            $issue = 'profile_changed';
            return null;
        }
        $profile = MerchantProfile::validate(json_decode($record['profile'], true, 16, JSON_THROW_ON_ERROR));
        if (!self::sellerEligible($profile, time())) {
            $issue = 'profile_invalid';
            return null;
        }

        $billing = new Address((int) $cart->id_address_invoice);
        $delivery = (int) $cart->id_address_invoice === (int) $cart->id_address_delivery ? $billing : new Address((int) $cart->id_address_delivery);
        if (!$billing->id || !$delivery->id || $billing->deleted || $delivery->deleted
            || (int) $billing->id_customer !== $customer || (int) $delivery->id_customer !== $customer) {
            return null;
        }
        $warehouse = $profile['warehouses'][0];
        $origin = MerchantProfile::dispatchTerritory($profile['warehouses']);
        $seller = self::sellerRegistration($profile);
        $billingTerritory = self::addressTerritory($billing);
        $destination = self::addressTerritory($delivery);
        if ($destination === null || $billingTerritory === null) {
            return null;
        }
        if ($destination === $origin) {
            $issue = 'domestic_delivery';
            return null;
        }
        $buyer = self::buyerVat($billingTerritory, $destination, (string) $billing->company, (string) $billing->vat_number, $origin);
        if ($buyer === null) {
            return null;
        }

        $issue = 'carrier_selection';
        $selected = json_decode((string) $cart->delivery_option, true);
        $carrierId = (int) $cart->id_carrier;
        if (!$carrierId || $selected !== [(int) $delivery->id => $carrierId . ',']) {
            return null;
        }
        $carrier = new Carrier($carrierId);
        if (!$carrier->id || !$carrier->active || $carrier->deleted || $carrier->is_module || $carrier->shipping_external
            || (int) $carrier->id_reference !== $settings['carrier']) {
            return null;
        }
        $issue = 'unsupported_cart';
        $lines = Db::getInstance()->executeS('SELECT cp.id_shop, cp.id_address_delivery, p.is_virtual, p.cache_is_pack,
            ps.ecotax AS product_ecotax, pas.ecotax AS combination_ecotax
            FROM `' . _DB_PREFIX_ . 'cart_product` cp INNER JOIN `' . _DB_PREFIX_ . 'product` p ON p.id_product = cp.id_product
            INNER JOIN `' . _DB_PREFIX_ . 'product_shop` ps ON ps.id_product = cp.id_product AND ps.id_shop = cp.id_shop
            LEFT JOIN `' . _DB_PREFIX_ . 'product_attribute_shop` pas ON pas.id_product_attribute = cp.id_product_attribute AND pas.id_shop = cp.id_shop
            WHERE cp.id_cart = ' . (int) $cart->id, true, false);
        if (!$lines) {
            return null;
        }
        foreach ($lines as $item) {
            if ((int) $item['id_shop'] !== $shop || !in_array((int) $item['id_address_delivery'], [0, (int) $delivery->id], true)
                || (bool) $item['is_virtual'] || (bool) $item['cache_is_pack'] || (float) $item['product_ecotax'] !== 0.0 || (float) $item['combination_ecotax'] !== 0.0) {
                return null;
            }
        }
        // PrestaShop can store 0 on individual rows and resolve the address at package level.
        $packages = $cart->getPackageList();
        if (count($packages) !== 1 || count($packages[$delivery->id] ?? []) !== 1
            || $cart->getDeliveryOption(null, true, false) !== $selected) {
            return null;
        }
        $payments = self::eligiblePayments($cart, $settings['payments'], self::paymentChoices($shop, $group));
        if (!$payments) {
            $issue = 'payment_unavailable';
            return null;
        }
        $check = self::verifyBuyer($context, $destination === 'GB-NIR' ? 'XI' : $destination, $buyer);
        if ($check['status'] !== 'confirmed') {
            $issue = $check['status'] === 'unavailable' ? 'vies_unavailable' : 'vies_unconfirmed';
            return null;
        }
        $issue = null;
        return [
            'shop' => $shop, 'cart' => (int) $cart->id, 'customer' => $customer, 'currency' => (int) $cart->id_currency, 'payments' => $payments,
            'profile' => $settings['profile'], 'revision' => $settings['revision'], 'warehouse' => $warehouse['id'],
            'origin' => $origin, 'destination' => $destination, 'invoiceAddress' => (int) $billing->id,
            'deliveryAddress' => (int) $delivery->id, 'carrier' => $carrierId, 'sellerVat' => $seller['number'],
            'sellerCheckedAt' => $seller['check']['checkedAt'], 'buyerVat' => $buyer, 'buyerCheckedAt' => $check['checkedAt'],
            'taxLocations' => [(int) $billing->id => self::taxLocation($billing), (int) $delivery->id => self::taxLocation($delivery)],
        ];
    }

    public static function addressTerritory(Address $address): ?string
    {
        return EuVatTerritory::forAddress((string) Country::getIsoById((int) $address->id_country), (string) $address->postcode);
    }

    public static function matchesTaxAddress(Address $address, array $route): bool
    {
        $location = self::taxLocation($address);
        $id = (int) $address->id;
        // Legacy Product::priceCalculation can construct a temporary address without an ID.
        return $id ? ($route['taxLocations'][$id] ?? null) === $location : in_array($location, $route['taxLocations'], true);
    }

    private static function taxLocation(Address $address): array
    {
        return [(int) $address->id_country, (int) $address->id_state, (string) $address->postcode];
    }

    public static function shopIssue(int $shop, int $group): ?string
    {
        return match (true) {
            !Configuration::get('PS_TAX', null, $group, $shop) => 'tax_disabled',
            (bool) Configuration::get('VATNUMBER_MANAGEMENT', null, $group, $shop) => 'legacy_vat',
            (bool) Configuration::get('PS_ATCP_SHIPWRAP', null, $group, $shop) => 'shipping_tax_mode',
            default => self::taxManagerIssue(),
        };
    }

    private static function taxManagerIssue(): ?string
    {
        $hook = Hook::getIdByName('taxManager');
        foreach (($hook ? Hook::getModulesFromHook($hook) : []) ?: [] as $row) {
            if ($row['name'] !== 'jooim_vat_manager' && Module::isEnabled($row['name'])) {
                return 'tax_manager_conflict';
            }
        }
        return null;
    }

    private static function verifyBuyer(Context $context, string $country, string $vat): array
    {
        $scope = hash_hmac('sha256', $context->shop->id . '/' . $context->cart->id . '/' . $context->customer->id . '/' . $vat, _COOKIE_KEY_);
        $previous = explode(':', (string) $context->cookie->{self::CHECK_COOKIE});
        $now = time();
        if (count($previous) === 3 && ctype_digit($previous[1]) && (int) $previous[1] <= $now) {
            $age = $now - (int) $previous[1];
            $same = hash_equals($scope, $previous[0]);
            if ($same && in_array($previous[2], MerchantVatRegistry::STATUSES, true)
                && $age < match ($previous[2]) { 'confirmed' => self::BUYER_TTL, 'not_confirmed' => 300, default => 30 }) {
                return ['checkedAt' => (int) $previous[1], 'status' => $previous[2]];
            }
            if (!$same && $age < 10) {
                return ['checkedAt' => $now, 'status' => 'unavailable'];
            }
        }
        $check = MerchantVatRegistry::check($country, $vat);
        $context->cookie->{self::CHECK_COOKIE} = $scope . ':' . $check['checkedAt'] . ':' . $check['status'];
        return $check;
    }

    public static function payable(Cart $cart): ?string
    {
        $prec = Context::getContext()->getComputingPrecision();
        $gross = 0.0;
        foreach ([Cart::ONLY_PRODUCTS, Cart::ONLY_SHIPPING, Cart::ONLY_DISCOUNTS, Cart::BOTH] as $type) {
            $gross = (float) $cart->getOrderTotal(true, $type);
            $net = (float) $cart->getOrderTotal(false, $type);
            if (!is_finite($gross) || Tools::ps_round($gross, $prec) !== Tools::ps_round($net, $prec)) {
                return null;
            }
        }
        return $gross > 0 ? number_format($gross, $prec, '.', '') : null;
    }

    public static function issue(array $route, Cart $cart, string $amount, string $payment): string
    {
        $expiry = min(time() + self::QUOTE_TTL, $route['buyerCheckedAt'] + self::BUYER_TTL);
        return $expiry . '.' . self::signature($route, self::checksum($cart), $amount, $payment, $expiry);
    }

    public static function confirm(string $token, array $route, Cart $cart, string $amount, string $payment): bool
    {
        if (!preg_match('/\A([0-9]{1,12})\.([0-9a-f]{64})\z/D', $token, $parts)) {
            return false;
        }
        $expiry = (int) $parts[1];
        return isset($route['payments'][$payment]) && $expiry > time() && $expiry <= time() + self::QUOTE_TTL
            && hash_equals(self::signature($route, self::checksum($cart), $amount, $payment, $expiry), $parts[2]);
    }

    private static function signature(array $route, string $checksum, string $amount, string $payment, int $expiry): string
    {
        return hash_hmac('sha256', json_encode([$route, $checksum, $amount, $payment, $expiry], JSON_THROW_ON_ERROR), _COOKIE_KEY_);
    }

    public static function record(array $route, string $amount, string $payment, array $cod = []): bool
    {
        $basis = match ($route['origin']) {
            'SK' => 'SK-VAT-43',
            'GB-NIR' => 'UK-NI-VAT-725',
            default => 'EU-VAT-138',
        };
        $decision = $route + ['payment' => $payment, 'amount' => $amount, 'treatedAt' => time(), 'legalBasis' => $basis, 'verificationProvider' => 'VIES'];
        if ($cod !== []) {
            $decision['cod'] = $cod;
        }
        unset($decision['customer'], $decision['taxLocations'], $decision['payments']);
        return Db::getInstance()->execute('INSERT INTO `' . _DB_PREFIX_ . 'jooim_vat_checkout_audit` (id_cart, id_shop, decision) VALUES ('
            . $route['cart'] . ', ' . $route['shop'] . ', \'' . pSQL(json_encode($decision, JSON_THROW_ON_ERROR))
            . '\') ON DUPLICATE KEY UPDATE decision = IF(id_order IS NULL, VALUES(decision), decision)');
    }

    public static function markOrder(\Order $order, array $route, string $amount, string $payment): void
    {
        if ((int) $order->id_cart === $route['cart'] && (int) $order->id_shop === $route['shop'] && $order->module === $payment
            && (int) $order->id_address_delivery === $route['deliveryAddress'] && (int) $order->id_address_invoice === $route['invoiceAddress']
            && (int) $order->id_carrier === $route['carrier'] && (int) $order->id_currency === $route['currency']
            && (float) $order->total_paid_tax_incl === (float) $order->total_paid_tax_excl && (float) $order->total_paid_tax_incl === (float) $amount) {
            Db::getInstance()->execute('UPDATE `' . _DB_PREFIX_ . 'jooim_vat_checkout_audit` SET id_order = ' . (int) $order->id
                . ' WHERE id_shop = ' . $route['shop'] . ' AND id_cart = ' . $route['cart'] . ' AND id_order IS NULL');
        }
    }

    public static function lock(Cart $cart): bool
    {
        $db = Db::getInstance();
        $key = 'joobox_vat_' . substr(hash('sha256', _DB_NAME_ . ':' . _DB_PREFIX_), 0, 20) . '_' . (int) $cart->id;
        if ((int) $db->getValue("SELECT GET_LOCK('$key', 0)", false) !== 1) {
            return false;
        }
        register_shutdown_function(static fn () => $db->getValue("SELECT RELEASE_LOCK('$key')", false));
        return true;
    }

    public static function invoiceIsExempt(\Order $order): bool
    {
        return self::invoiceDecision($order) !== null;
    }

    public static function invoiceDecision(\Order $order): ?array
    {
        return (float) $order->total_paid_tax_incl === (float) $order->total_paid_tax_excl
            ? self::orderDecision($order) : null;
    }

    public static function orderDecision(\Order $order): ?array
    {
        if (!(int) $order->id) {
            return null;
        }
        $raw = Db::getInstance()->getValue('SELECT decision FROM `' . _DB_PREFIX_ . 'jooim_vat_checkout_audit` WHERE id_shop = '
            . (int) $order->id_shop . ' AND id_cart = ' . (int) $order->id_cart . ' AND id_order = ' . (int) $order->id, false);
        $decision = is_string($raw) ? json_decode($raw, true) : null;
        return is_array($decision) && in_array($decision['legalBasis'] ?? null, ['SK-VAT-43', 'UK-NI-VAT-725', 'EU-VAT-138'], true)
            ? $decision : null;
    }
}
