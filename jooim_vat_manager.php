<?php

if (!defined('_PS_VERSION_')) {
    exit;
}

use Joobox\VatManager\Admin\ProfileForm;
use Joobox\VatManager\Admin\SettingsPage;
use Joobox\VatManager\Infrastructure\EuCheckout;
use Joobox\VatManager\Infrastructure\EcardCheckout;
use Joobox\VatManager\Infrastructure\GithubReleaseCheck;
use Joobox\VatManager\Infrastructure\MerchantProfile;
use Joobox\VatManager\Infrastructure\MerchantVatRegistry;
use Joobox\VatManager\Infrastructure\OrderVatReview;
use Joobox\VatManager\Infrastructure\ShopProfileStore;
use PrestaShop\PrestaShop\Adapter\Presenter\Cart\CartPresenter;
use PrestaShop\PrestaShop\Adapter\SymfonyContainer;
use PrestaShop\PrestaShop\Core\Grid\Column\Type\DataColumn;

final class Jooim_vat_manager extends Module
{
    private const MIN_PRESTASHOP = '8.0.0';
    private const MAX_PRESTASHOP = '9.99.99';

    private const CHECKOUT_HOOKS = ['actionFrontControllerInitAfter', 'actionFrontControllerSetVariables', 'actionTaxManager',
        'actionPresentPaymentOptions', 'actionPresentCart', 'displayCheckoutSummaryTop', 'actionValidateOrder', 'displayPDFInvoice'];

    private const ORDER_REVIEW_HOOKS = ['displayAdminOrderTop', 'actionOrderGridQueryBuilderModifier', 'actionOrderGridDefinitionModifier'];
    private const ORDER_REVIEW_COLUMN = 'jooim_vat_review';

    private ?array $vatRoute = null;
    private ?string $vatIssue = null;
    private ?string $vatAmount = null;
    private ?string $vatPayment = null;

    public function __construct()
    {
        $this->name = 'jooim_vat_manager';
        $this->tab = 'billing_invoicing';
        $this->version = '1.00.00';
        $this->author = 'JOO INTERNET MEDIA LTD';
        $this->bootstrap = true;
        $this->need_instance = 0;
        $this->ps_versions_compliancy = ['min' => self::MIN_PRESTASHOP, 'max' => self::MAX_PRESTASHOP];

        parent::__construct();
        if ($this->supportsPlatform()) {
            require_once __DIR__ . '/src/bootstrap.php';
        }

        $this->displayName = $this->getTranslator()->trans('JOObox VAT Manager – International Tax Compliance', [], 'Modules.Jooimvatmanager.Admin');
        $this->description = $this->getTranslator()->trans('Manage international tax profiles and configure VAT treatment for eligible cross-border business deliveries.', [], 'Modules.Jooimvatmanager.Admin');
    }

    public function isUsingNewTranslationSystem()
    {
        return true;
    }

    private function supportsPlatform(): bool
    {
        return PHP_INT_SIZE >= 8 && PHP_VERSION_ID >= 80100
            && version_compare(_PS_VERSION_, self::MIN_PRESTASHOP, '>=')
            && version_compare(_PS_VERSION_, self::MAX_PRESTASHOP, '<=');
    }

    public function install()
    {
        if (!$this->supportsPlatform()) {
            return false;
        }
        require_once __DIR__ . '/src/bootstrap.php';
        try {
            foreach ([...ShopProfileStore::schema(_DB_PREFIX_), EuCheckout::schema(), OrderVatReview::schema()] as $sql) {
                if (!Db::getInstance()->execute($sql)) {
                    return false;
                }
            }
        } catch (Throwable $error) {
            return false;
        }
        if (!parent::install()) {
            return false;
        }
        if (!$this->registerHook(['displayFooter', ...self::CHECKOUT_HOOKS, ...self::ORDER_REVIEW_HOOKS])) {
            parent::uninstall();
            return false;
        }
        return true;
    }

    public function hookDisplayFooter($params)
    {
        return $this->display(__FILE__, 'views/templates/hook/footer.tpl');
    }

    public function getContent()
    {
        if (!$this->supportsPlatform()) {
            return $this->displayError($this->getTranslator()->trans('This PrestaShop or PHP version is outside the module target range.', [], 'Modules.Jooimvatmanager.Admin'));
        }
        require_once __DIR__ . '/src/bootstrap.php';

        $employee = $this->context->employee ?? null;
        $shop = !Shop::isFeatureActive() || Shop::getContext() === Shop::CONTEXT_SHOP
            ? (int) ($this->context->shop->id ?? 0)
            : 0;
        $canConfigure = $employee && (int) $employee->id > 0 && $employee->can('edit', 'AdminModulesSf')
            && $this->getPermission('configure');
        $canEdit = $canConfigure && $shop > 0 && $employee->hasAuthOnShop($shop);
        $url = $this->context->link->getAdminLink('AdminModules', true, [], ['configure' => $this->name]);
        $token = Tools::getAdminTokenLite('AdminModules');
        $page = new SettingsPage($this, $this->_path, $url, $shop, $token);
        $tab = ($_GET['vat_tab'] ?? '') === 'manual' ? 'manual' : 'settings';
        $operation = $_POST['jooim_vat_action'] ?? '';
        if ($operation !== '' || isset($_POST['jooim_vat_save'])) {
            $allowed = match ($operation) {
                'save', 'delete', 'checkout' => $canEdit,
                'refresh' => $canConfigure,
                default => false,
            };
            if (!$allowed || !$this->validSubmission($shop, $token)) {
                return $this->displayError($this->getTranslator()->trans('Invalid or expired settings request.', [], 'Modules.Jooimvatmanager.Admin'));
            }
        }

        $update = GithubReleaseCheck::latest($canConfigure, $operation === 'refresh');
        if ($operation === 'refresh') {
            Tools::redirectAdmin($page->tabUrl($tab));
        }
        if ($operation === '' && $tab === 'manual') {
            return $page->render('manual', $page->manual(), $update, $canConfigure, '');
        }

        $message = '';
        $content = '';
        $checkoutInput = null;
        $checkoutError = '';
        if (!$canEdit) {
            $content = '<p>' . htmlspecialchars($this->getTranslator()->trans('Select a shop you are authorized to configure.', [], 'Modules.Jooimvatmanager.Admin'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</p>';
        } else {
            try {
                $store = $this->profileStore();
                $store->upgradeLegacySchema();
                if ($operation === '' || $operation === 'checkout') {
                    $this->registerOrderReviewHooks($shop);
                }
                $form = new ProfileForm($shop, (int) ($this->context->shop->id_shop_group ?? 0), (int) ($this->context->language->id ?? 1));
                if ($operation === 'checkout') {
                    $checkoutInput = [
                        'profile' => $this->requestNumber($_POST['vat_checkout_profile'] ?? '', 1) ?: 0,
                        'carrier' => $this->requestNumber($_POST['vat_checkout_carrier'] ?? '', 1) ?: 0,
                        'enabled' => ($_POST['vat_checkout_enabled'] ?? null) === '1',
                        'confirmed' => ($_POST['vat_checkout_attest'] ?? null) === '1',
                        'payments' => EuCheckout::paymentNames($_POST['vat_checkout_payments'] ?? []),
                    ];
                    $result = $this->saveCheckout($store, $shop, (int) $this->context->shop->id_shop_group, $checkoutInput);
                    if (in_array($result, ['checkout_saved', 'checkout_draft'], true)) {
                        Tools::redirectAdmin($page->resultUrl($result));
                    } else {
                        $checkoutError = $result;
                    }
                    $content = $page->profiles($store->all($shop), $form);
                } elseif (in_array($operation, ['save', 'delete'], true)) {
                    [$message, $editor, $result] = $this->changeProfile($store, $page, $form, $shop, (int) $employee->id, $operation);
                    if ($result !== '') {
                        Tools::redirectAdmin($page->resultUrl($result));
                    }
                    $content = $editor ?? $page->profiles($store->all($shop), $form);
                } else {
                    [$content, $message] = $this->profileView($store, $page, $form, $shop);
                }
                if (($_GET['vat_view'] ?? '') === '' && !in_array($operation, ['save', 'delete'], true)) {
                    $content .= $page->checkoutSettings(
                        EuCheckout::settings($shop, (int) $this->context->shop->id_shop_group),
                        $store->all($shop),
                        EuCheckout::carriers((int) $this->context->language->id),
                        EuCheckout::shopIssue($shop, (int) $this->context->shop->id_shop_group),
                        EuCheckout::paymentChoices($shop, (int) $this->context->shop->id_shop_group),
                        $checkoutInput,
                        $checkoutError
                    );
                }
            } catch (Throwable $error) {
                $message = $this->displayError($this->getTranslator()->trans('Unable to access the draft profiles. Reload and try again.', [], 'Modules.Jooimvatmanager.Admin'));
            }
        }

        return $page->render('settings', $content, $update, $canConfigure, $message);
    }

    private function registerOrderReviewHooks(int $shop): void
    {
        $missing = array_filter(self::ORDER_REVIEW_HOOKS, fn (string $hook): bool => !$this->isRegisteredInHook($hook));
        if (!$missing) {
            return;
        }
        if (!Db::getInstance()->execute(EuCheckout::schema()) || !Db::getInstance()->execute(OrderVatReview::schema())) {
            throw new RuntimeException('Unable to prepare VAT order review');
        }
        foreach ($missing as $hook) {
            if (!$this->registerHook($hook, [$shop])) {
                throw new RuntimeException('Unable to register VAT order review');
            }
        }
    }

    public function hookActionOrderGridDefinitionModifier(array $params): void
    {
        $params['definition']->getColumns()->addAfter('osname', (new DataColumn(self::ORDER_REVIEW_COLUMN))
            ->setName($this->getTranslator()->trans('VAT review', [], 'Modules.Jooimvatmanager.Admin'))
            ->setOptions(['field' => self::ORDER_REVIEW_COLUMN, 'sortable' => false, 'clickable' => false]));
    }

    public function hookActionOrderGridQueryBuilderModifier(array $params): void
    {
        $params['search_query_builder']
            ->leftJoin('o', _DB_PREFIX_ . 'jooim_vat_checkout_audit', 'jooim_vat_audit',
                'jooim_vat_audit.id_shop = o.id_shop AND jooim_vat_audit.id_cart = o.id_cart AND jooim_vat_audit.id_order = o.id_order')
            ->leftJoin('jooim_vat_audit', _DB_PREFIX_ . OrderVatReview::TABLE, 'jooim_vat_review',
                'jooim_vat_review.id_shop = jooim_vat_audit.id_shop AND jooim_vat_review.id_order = jooim_vat_audit.id_order')
            ->addSelect("CASE WHEN jooim_vat_audit.id_order IS NULL THEN '—'
                WHEN jooim_vat_review.id_order IS NULL THEN :jooim_vat_pending ELSE :jooim_vat_reviewed END AS " . self::ORDER_REVIEW_COLUMN)
            ->setParameter('jooim_vat_pending', $this->getTranslator()->trans('VAT exempt · Review required', [], 'Modules.Jooimvatmanager.Admin'))
            ->setParameter('jooim_vat_reviewed', $this->getTranslator()->trans('VAT exempt · Reviewed', [], 'Modules.Jooimvatmanager.Admin'));
    }

    public function hookDisplayAdminOrderTop(array $params): string
    {
        $id = (int) ($params['id_order'] ?? 0);
        $employee = $this->context->employee ?? null;
        if ($id < 1 || !$employee || !(int) $employee->id || !$employee->can('view', 'AdminOrders')) {
            return '';
        }
        $order = new Order($id);
        if (!(int) $order->id || !$employee->hasAuthOnShop((int) $order->id_shop)) {
            return '';
        }
        $decision = EuCheckout::orderDecision($order);
        if ($decision === null) {
            return '';
        }
        $reviewedAt = OrderVatReview::reviewedAt($order);
        $canReview = $employee->can('edit', 'AdminOrders');
        $token = hash_hmac('sha256', 'jooim-vat-order-review:' . (int) $order->id_shop . ':' . $id,
            Tools::getAdminTokenLite('AdminOrders'));
        $submitted = $_POST['jooim_vat_review_token'] ?? null;
        $error = false;
        if ($reviewedAt === null && $canReview && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && is_string($submitted)) {
            if (hash_equals($token, $submitted) && OrderVatReview::markReviewed($order, (int) $employee->id)) {
                $reviewedAt = OrderVatReview::reviewedAt($order);
            }
            $error = $reviewedAt === null;
        }

        $escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $status = $reviewedAt === null ? $this->getTranslator()->trans('VAT exempt · Review required', [], 'Modules.Jooimvatmanager.Admin') : $this->getTranslator()->trans('VAT exempt · Reviewed', [], 'Modules.Jooimvatmanager.Admin');
        $details = sprintf($this->getTranslator()->trans('VAT territory %s → %s', [], 'Modules.Jooimvatmanager.Admin'), $decision['origin'] ?? '—', $decision['destination'] ?? '—');
        $numbers = sprintf($this->getTranslator()->trans('Dispatch VAT number %s · Customer VAT number %s', [], 'Modules.Jooimvatmanager.Admin'), $decision['sellerVat'] ?? '—', $decision['buyerVat'] ?? '—');
        $html = '<section class="alert ' . ($reviewedAt === null ? 'alert-warning' : 'alert-success') . '">'
            . '<h3>' . $escape($status) . '</h3><p>' . $escape($details) . '<br>' . $escape($numbers) . '</p>';
        if ($reviewedAt !== null) {
            return $html . '<p>' . $escape(sprintf($this->getTranslator()->trans('Review recorded on %s UTC', [], 'Modules.Jooimvatmanager.Admin'), $reviewedAt)) . '</p></section>';
        }
        $html .= '<p>' . $escape($this->getTranslator()->trans('Check the customer company, VAT number and delivery details before dispatch.', [], 'Modules.Jooimvatmanager.Admin')) . '</p>';
        if ($error) {
            $html .= '<p role="alert">' . $escape($this->getTranslator()->trans('The VAT review could not be saved. Reload the order and try again.', [], 'Modules.Jooimvatmanager.Admin')) . '</p>';
        }
        if ($canReview) {
            $html .= '<form method="post"><input type="hidden" name="jooim_vat_review_token" value="' . $escape($token)
                . '"><button class="btn btn-primary" type="submit">' . $escape($this->getTranslator()->trans('Mark VAT review complete', [], 'Modules.Jooimvatmanager.Admin')) . '</button></form>';
        }
        return $html . '</section>';
    }

    private function saveCheckout(ShopProfileStore $store, int $shop, int $group, array $input): string
    {
        try {
            $record = $input['profile'] ? $store->load($shop, $input['profile']) : null;
            $carrierAvailable = isset(EuCheckout::carriers((int) $this->context->language->id)[$input['carrier']]);
            if (!$input['enabled'] && (!$record || !$carrierAvailable)) {
                // Turning off checkout also works when a previously saved choice is no longer available.
                $saved = EuCheckout::settings($shop, $group);
                $saved['enabled'] = false;
                return EuCheckout::save($shop, $group, $saved) ? 'checkout_saved' : 'save_failed';
            }
            if (!$record) {
                return 'choose_profile';
            }
            if ($input['enabled'] && !EuCheckout::sellerEligible($record['profile'], time())) {
                return 'profile_unavailable';
            }
            if (!$carrierAvailable) {
                return $input['carrier'] ? 'carrier_unavailable' : 'choose_carrier';
            }
            if ($input['enabled'] && !$input['confirmed']) {
                return 'confirm_dispatch';
            }

            $paymentIssue = EuCheckout::paymentIssue($input['payments'], EuCheckout::paymentChoices($shop, $group));
            if ($input['enabled'] && $paymentIssue !== null) {
                return $paymentIssue;
            }
            $blocked = $input['enabled'] && EuCheckout::shopIssue($shop, $group) !== null;
            $saved = [
                'profile' => $record['id'], 'revision' => $record['revision'], 'carrier' => $input['carrier'],
                'confirmed' => $input['confirmed'], 'enabled' => $input['enabled'] && !$blocked, 'payments' => $input['payments'],
            ];
            if ($saved['enabled']) {
                if (!Db::getInstance()->execute(EuCheckout::schema())) {
                    return 'save_failed';
                }
                foreach (self::CHECKOUT_HOOKS as $hook) {
                    if (!$this->isRegisteredInHook($hook) && !$this->registerHook($hook, [$shop])) {
                        return 'save_failed';
                    }
                }
            }
            if (!EuCheckout::save($shop, $group, $saved)) {
                return 'save_failed';
            }
            return $blocked ? 'checkout_draft' : 'checkout_saved';
        } catch (Throwable $error) {
            return 'save_failed';
        }
    }

    public function hookActionFrontControllerInitAfter(array $params): void
    {
        $controller = $params['controller'] ?? null;
        $cart = $this->context->cart ?? null;
        if (!$this->supportsPlatform() || !$controller instanceof ModuleFrontController || !$cart instanceof Cart || !$cart->id) {
            return;
        }
        $submitted = $_POST[EuCheckout::QUOTE] ?? null;
        if ($submitted === null && !$this->euCheckoutEnabled()) {
            return;
        }
        try {
            $shop = $this->context->shop;
            $payment = EuCheckout::paymentForController($controller, array_map(
                static fn (array $choice) => $choice['entry'], EuCheckout::paymentChoices((int) $shop->id, (int) $shop->id_shop_group)
            ));
            if ($payment === null || ($submitted !== null && (!EuCheckout::lock($cart) || $cart->OrderExists()))) {
                if ($submitted !== null) {
                    $this->returnToCheckout($controller);
                }
                return;
            }

            // The core checkout session includes normally taxed prices. The signed payment quote uses the exempt prices.
            $saved = EuCheckout::savedSession($cart);
            if (!EuCheckout::shippingConfirmed($saved) || !hash_equals((string) ($saved['checksum'] ?? ''), EuCheckout::checksum($cart))) {
                if ($submitted !== null) {
                    $this->returnToCheckout($controller);
                }
                return;
            }
            $route = EuCheckout::route($this->context, $this->vatIssue);
            if ($route === null) {
                if ($submitted !== null) {
                    $this->returnToCheckout($controller);
                }
                return;
            }
            $this->setVatRoute($cart, $route);
            $amount = $this->vatRoute !== null ? EuCheckout::payable($cart) : null;
            if ($amount === null && $submitted === null) {
                return;
            }
            if ($amount === null || !is_string($submitted) || strlen($submitted) > 77
                || !EuCheckout::confirm($submitted, $this->vatRoute, $cart, $amount, $payment)
                || !EuCheckout::record($this->vatRoute, $amount, $payment)) {
                $this->setVatRoute($cart, null);
                $this->returnToCheckout($controller);
                return;
            }
            $this->vatAmount = $amount;
            $this->vatPayment = $payment;
        } catch (Throwable $error) {
            $this->setVatRoute($cart, null);
            if ($submitted !== null) {
                $this->returnToCheckout($controller);
            }
        }
    }

    private function euCheckoutEnabled(): bool
    {
        $shop = $this->context->shop;
        return (int) $shop->id > 0 && EuCheckout::settings((int) $shop->id, (int) $shop->id_shop_group)['enabled'];
    }

    private function checkoutAddressEdit(): bool
    {
        return (bool) array_intersect(['newAddress', 'editAddress', 'deleteAddress', 'use_same_address', 'submitReorder',
            'saveAddress', 'confirm-addresses', 'delivery_option', 'confirmDeliveryOption'], array_keys($_GET));
    }

    public function hookActionFrontControllerSetVariables(array $params): void
    {
        $controller = $this->context->controller ?? null;
        $cart = $this->context->cart ?? null;
        if (!$controller instanceof OrderController || !$cart instanceof Cart || !isset($params['templateVars']['cart'])
            || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET' || $this->checkoutAddressEdit() || !$this->euCheckoutEnabled()) {
            return;
        }
        try {
            // OrderController has already restored and saved its checkout steps with native prices.
            $checkout = $controller->getCheckoutProcess();
            if ($checkout->hasErrors()) {
                return;
            }
            $steps = $checkout->getDataToPersist();
            if (!EuCheckout::shippingConfirmed($steps)) {
                $this->vatIssue = ($steps['checkout-addresses-step']['step_is_complete'] ?? false) ? 'shipping_pending' : null;
                return;
            }
            $this->setVatRoute($cart, EuCheckout::route($this->context, $this->vatIssue));
            if ($this->vatRoute !== null) {
                $presented = (new CartPresenter())->present($cart, true);
                if (!empty($presented['minimalPurchaseRequired'])) {
                    $this->setVatRoute($cart, null);
                    $this->vatIssue = 'unsupported_cart';
                    return;
                }
                $params['templateVars']['cart'] = $presented;
            }
        } catch (Throwable $error) {
            $this->setVatRoute($cart, null);
        }
    }

    private function setVatRoute(Cart $cart, ?array $route): void
    {
        if ($this->vatRoute !== $route) {
            $this->vatRoute = $route;
            EuCheckout::resetPrices($cart);
            if ($route === null) {
                return;
            }
            $payments = EuCheckout::paymentOptionsAtCurrentTax($cart, $route['payments']);
            if (!$payments || EuCheckout::payable($cart) === null) {
                $this->vatIssue = $payments ? 'unsupported_cart' : 'payment_unavailable';
                $this->vatRoute = null;
                EuCheckout::resetPrices($cart);
                return;
            }
            $this->vatRoute['payments'] = $payments;
        }
    }

    private function returnToCheckout(FrontController $controller): void
    {
        $controller->errors[] = $this->getTranslator()->trans('The VAT calculation changed. Review your order total and confirm the payment again.', [], 'Modules.Jooimvatmanager.Shop');
        $controller->redirectWithNotifications($this->context->link->getPageLink('order', true));
    }

    public function hookTaxManager(array $params)
    {
        $route = $this->vatRoute;
        $address = $params['address'] ?? null;
        $cart = $this->context->cart ?? null;
        if ($route === null || !$address instanceof Address || !$cart instanceof Cart
            || (int) $this->context->shop->id !== $route['shop'] || !EuCheckout::cartMatches($cart, $route)
            || !EuCheckout::matchesTaxAddress($address, $route)) {
            return false;
        }
        return new class implements TaxManagerInterface {
            // The module hook has already selected this manager for a verified cart and address.
            public static function isAvailableForThisAddress(Address $address) { return false; }
            public function getTaxCalculator() { return new TaxCalculator([]); }
        };
    }

    public function hookActionTaxManager(array $params)
    {
        return $this->hookTaxManager($params);
    }

    public function hookActionPresentPaymentOptions(array $params): void
    {
        if ($this->vatRoute === null) {
            return;
        }
        $allowed = [];
        try {
            $cart = $this->context->cart;
            $amount = EuCheckout::payable($cart);
            if ($amount !== null) {
                foreach ($params['paymentOptions'] as $name => $options) {
                    $entry = $this->vatRoute['payments'][$name] ?? null;
                    if ($entry === null) {
                        continue;
                    }
                    $action = $this->context->link->getModuleLink($name, $entry, EuCheckout::paymentParameters($name), true);
                    foreach ($options as $option) {
                        if (!empty($option['form']) || ($option['action'] ?? null) !== $action) {
                            continue;
                        }
                        $option['inputs'][EuCheckout::QUOTE] = ['type' => 'hidden', 'name' => EuCheckout::QUOTE,
                            'value' => EuCheckout::issue($this->vatRoute, $cart, $amount, $name)];
                        $allowed[$name][] = $option;
                    }
                }
            }
        } catch (Throwable $error) {
            $allowed = [];
        }
        $params['paymentOptions'] = $allowed;
    }

    public function hookActionPresentCart(array $params): void
    {
        if ($this->vatRoute === null || !$this->context->controller instanceof OrderController || !isset($params['presentedCart'])) {
            return;
        }
        $presented = &$params['presentedCart'];
        if (!is_array($presented) && !$presented instanceof PrestaShop\PrestaShop\Adapter\Presenter\Cart\CartLazyArray) {
            return;
        }
        $labels = $presented['labels'];
        $totals = $presented['totals'];
        $subtotals = $presented['subtotals'];
        $labels['tax_short'] = $labels['tax_long'] = $this->getTranslator()->trans('(VAT exempt)', [], 'Modules.Jooimvatmanager.Admin');
        $totals['total_including_tax']['label'] = $this->getTranslator()->trans('Total (VAT exempt)', [], 'Modules.Jooimvatmanager.Admin');
        $subtotals['tax'] = null;
        foreach (['labels' => $labels, 'totals' => $totals, 'subtotals' => $subtotals] as $entry => $value) {
            if (is_array($presented)) {
                $presented[$entry] = $value;
            } else {
                $presented->offsetSet($entry, $value, true);
            }
        }
    }

    public function hookDisplayCheckoutSummaryTop(array $params): string
    {
        if ($this->vatRoute !== null) {
            $message = $this->getTranslator()->trans('VAT exemption for an intra-EU business delivery. The order total is checked again when you confirm payment.', [], 'Modules.Jooimvatmanager.Shop');
        } elseif ($this->euCheckoutEnabled() && $this->context->cart instanceof Cart && $this->context->cart->id_address_invoice) {
            $cart = $this->context->cart ?? null;
            $billing = new Address((int) $cart->id_address_invoice);
            if ((int) $billing->id_customer !== (int) $cart->id_customer || trim((string) $billing->company) === ''
                || trim((string) $billing->vat_number) === '') {
                return '';
            }
            if ($this->vatIssue === 'domestic_delivery') {
                return '';
            }
            $billingCountry = EuCheckout::addressTerritory($billing);
            $delivery = (int) $cart->id_address_invoice === (int) $cart->id_address_delivery ? $billing : new Address((int) $cart->id_address_delivery);
            $destination = EuCheckout::addressTerritory($delivery);
            $euBusinessNumber = $billingCountry === null ? null : EuCheckout::buyerVat($billingCountry, $billingCountry, $billing->company, $billing->vat_number);
            $message = match (true) {
                $euBusinessNumber !== null && $destination !== null && $billingCountry !== $destination => $this->getTranslator()->trans('For the VAT exemption, choose a delivery address in the VAT territory that issued the VAT number. The displayed total uses the shop tax rules.', [], 'Modules.Jooimvatmanager.Shop'),
                $euBusinessNumber !== null && $destination === null
                    => $this->getTranslator()->trans('This destination requires a manual VAT review. The displayed total uses the shop tax rules.', [], 'Modules.Jooimvatmanager.Shop'),
                $euBusinessNumber !== null => $this->checkoutCustomerNotice(),
                default => $this->getTranslator()->trans('The VAT exemption requires a VIES-confirmed VAT number and a confirmed carrier to the same VAT territory as the billing address. The displayed total uses the shop tax rules.', [], 'Modules.Jooimvatmanager.Shop'),
            };
        } else {
            return '';
        }
        return '<p class="alert alert-info">' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</p>';
    }

    private function checkoutCustomerNotice(): string
    {
        return match ($this->vatIssue) {
            'shipping_pending' => $this->getTranslator()->trans('Confirm an eligible delivery method to update the VAT calculation.', [], 'Modules.Jooimvatmanager.Shop'),
            'carrier_selection' => $this->getTranslator()->trans('The selected delivery method is outside the VAT exemption setup. Choose an eligible carrier to recalculate.', [], 'Modules.Jooimvatmanager.Shop'),
            'vies_unavailable' => $this->getTranslator()->trans('The VAT registry is temporarily unavailable. The displayed total uses the shop tax rules.', [], 'Modules.Jooimvatmanager.Shop'),
            'vies_unconfirmed' => $this->getTranslator()->trans('VIES did not confirm the VAT number. Check the billing address. The displayed total uses the shop tax rules.', [], 'Modules.Jooimvatmanager.Shop'),
            'payment_unavailable', 'profile_changed', 'profile_invalid',
            'tax_disabled', 'legacy_vat', 'shipping_tax_mode', 'tax_manager_conflict', 'unsupported_cart'
                => $this->getTranslator()->trans('VAT exemption is unavailable for this checkout. The displayed total uses the shop tax rules.', [], 'Modules.Jooimvatmanager.Shop'),
            default => $this->getTranslator()->trans('Confirm your addresses and continue to delivery. The VAT calculation is updated after you confirm an eligible carrier.', [], 'Modules.Jooimvatmanager.Shop'),
        };
    }

    /** Return the approved amount only inside the payment request that confirmed the quote. */
    public function jooimVatApprovedAmount(Cart $cart, string $payment): ?string
    {
        if ($this->vatPayment !== $payment || $this->vatRoute === null || $this->context->cart !== $cart
            || !EuCheckout::cartMatches($cart, $this->vatRoute) || $this->vatAmount !== EuCheckout::payable($cart)) {
            return null;
        }
        return $this->vatAmount;
    }

    /** Store the exact pending order and signed request parameters before leaving the shop. */
    public function jooimVatRecordEcard(Order $order, object $gateway, string $amount, string $nonce, string $currency): bool
    {
        return $this->vatPayment === EcardCheckout::MODULE && $this->vatRoute !== null && $this->vatAmount !== null
            && (int) $order->id_cart === $this->vatRoute['cart'] && (int) $order->id_shop === $this->vatRoute['shop']
            && $order->module === EcardCheckout::MODULE && EcardCheckout::amount($this->vatAmount) === $amount
            && EcardCheckout::record($order, $gateway, $amount, $nonce, $currency);
    }

    /** Handle the bank callback for an audited order, including when VAT checkout is turned off. */
    public function jooimVatHandleEcardReturn(int $orderId, object $gateway): bool
    {
        try {
            $status = EcardCheckout::handleReturn($orderId, $gateway, $this->context, $_POST, $_SERVER['REQUEST_METHOD'] ?? '');
            if ($status === null) {
                return false;
            }
            if ($status !== 200) {
                http_response_code($status);
                return true;
            }
            $order = new Order($orderId);
            if ((int) ($this->context->customer->id ?? 0) === (int) $order->id_customer) {
                Tools::redirect($this->context->link->getPageLink('order-confirmation', true, null, [
                    'id_cart' => (int) $order->id_cart, 'id_module' => (int) $gateway->id, 'id_order' => $orderId, 'key' => $order->secure_key,
                ]));
                return true;
            }
            Tools::redirect($this->context->link->getPageLink('history', true));
            return true;
        } catch (Throwable $error) {
            http_response_code(503);
            return true;
        }
    }

    /** COD has independently verified the signed fee and inserted its native service line. */
    public function jooimVatFinalizeCod(Cart $cart, string $approvedAmount, float $total, float $fee): bool
    {
        if ($this->vatPayment !== EuCheckout::COD || $this->vatRoute === null || $this->context->cart !== $cart
            || !EuCheckout::cartMatches($cart, $this->vatRoute) || $this->vatAmount !== $approvedAmount
            || !is_finite($total) || !is_finite($fee) || $fee < 0 || $cart->OrderExists()) {
            return false;
        }
        $amount = EuCheckout::payable($cart);
        $precision = (int) $this->context->currency->precision;
        if ($amount === null || (float) $amount !== $total
            || Tools::ps_round($total, $precision) > Tools::ps_round((float) $approvedAmount + $fee, $precision)
            || !EuCheckout::record($this->vatRoute, $amount, EuCheckout::COD,
                ['approvedCartAmount' => $approvedAmount, 'disclosedFee' => $fee])) {
            return false;
        }
        $this->vatAmount = $amount;
        return true;
    }

    public function hookActionValidateOrder(array $params): void
    {
        if ($this->vatRoute !== null && $this->vatAmount !== null && $this->vatPayment !== null && ($params['order'] ?? null) instanceof Order) {
            EuCheckout::markOrder($params['order'], $this->vatRoute, $this->vatAmount, $this->vatPayment);
        }
    }

    /** Confirm that the native order was linked to the exemption audit before an external charge. */
    public function jooimVatOrderIsExempt(Order $order): bool
    {
        return $this->supportsPlatform() && EuCheckout::invoiceIsExempt($order);
    }

    public function hookDisplayPDFInvoice(array $params): string
    {
        $invoice = $params['object'] ?? null;
        if (!$invoice instanceof OrderInvoice || !$this->supportsPlatform()) {
            return '';
        }
        try {
            $order = new Order((int) $invoice->id_order);
            $decision = EuCheckout::invoiceDecision($order);
            if ($decision !== null) {
                $locale = Language::getLocaleById((int) $order->id_lang);
                $note = match ($decision['legalBasis']) {
                    'SK-VAT-43' => $this->getTranslator()->trans('VAT exempt intra-Community supply of goods under Section 43 of the Slovak VAT Act.', [], 'Modules.Jooimvatmanager.Shop', $locale),
                    'UK-NI-VAT-725' => $this->getTranslator()->trans('Zero-rated supply of goods from Northern Ireland under UK VAT Notice 725.', [], 'Modules.Jooimvatmanager.Shop', $locale),
                    'EU-VAT-138' => $this->getTranslator()->trans('VAT exempt intra-Community supply of goods under Article 138 of Directive 2006/112/EC.', [], 'Modules.Jooimvatmanager.Shop', $locale),
                };
                $ids = sprintf($this->getTranslator()->trans('Dispatch VAT number %s · Customer VAT number %s', [], 'Modules.Jooimvatmanager.Shop', $locale), $decision['sellerVat'] ?? '', $decision['buyerVat'] ?? '');
                return '<p>' . htmlspecialchars($note, ENT_QUOTES, 'UTF-8') . '<br>' . htmlspecialchars($ids, ENT_QUOTES, 'UTF-8') . '</p>';
            }
        } catch (Throwable $error) {
        }
        return '';
    }

    private function profileStore(): ShopProfileStore
    {
        $container = SymfonyContainer::getInstance();
        if ($container === null) {
            throw new RuntimeException('Back Office container unavailable');
        }
        return new ShopProfileStore($container->get('doctrine')->getConnection(), _DB_PREFIX_);
    }

    private function validSubmission(int $shop, string $token): bool
    {
        $provided = $_POST['token'] ?? null;
        return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'
            && is_string($provided) && hash_equals($token, $provided)
            && ($_POST['shop'] ?? null) === (string) $shop;
    }

    private function profileView(ShopProfileStore $store, SettingsPage $page, ProfileForm $form, int $shop): array
    {
        $view = $_GET['vat_view'] ?? '';
        if ($view === 'new') {
            return [$page->editor(null, null, bin2hex(random_bytes(16)), $form), ''];
        }
        if (in_array($view, ['edit', 'delete'], true)) {
            $id = $this->requestNumber($_GET['vat_profile'] ?? '', 1);
            $record = $id === false ? null : $store->load($shop, $id);
            if ($record === null) {
                return [$page->profiles($store->all($shop), $form), $this->displayError($this->getTranslator()->trans('Draft profile not found in this shop.', [], 'Modules.Jooimvatmanager.Admin'))];
            }
            $openWarehouses = ($_GET['vat_section'] ?? '') === 'warehouses';
            return [$view === 'edit' ? $page->editor($record, null, '', $form, $openWarehouses) : $page->confirmDelete($record), ''];
        }
        $message = match ($_GET['vat_result'] ?? '') {
            'checkout_saved' => $this->displayConfirmation($this->getTranslator()->trans('Checkout settings saved.', [], 'Modules.Jooimvatmanager.Admin')),
            'checkout_draft' => $this->displayConfirmation($this->getTranslator()->trans('Checkout settings saved as a draft. VAT exemption is disabled. Review the checkout status before enabling it.', [], 'Modules.Jooimvatmanager.Admin')),
            'saved' => $this->displayConfirmation($this->getTranslator()->trans('Draft tax profile saved.', [], 'Modules.Jooimvatmanager.Admin')),
            'deleted' => $this->displayConfirmation($this->getTranslator()->trans('Draft profile deleted.', [], 'Modules.Jooimvatmanager.Admin')),
            default => '',
        };
        return [$page->profiles($store->all($shop), $form), $message];
    }

    private function changeProfile(ShopProfileStore $store, SettingsPage $page, ProfileForm $form, int $shop, int $employee, string $operation): array
    {
        $id = $this->requestNumber($_POST['profile_id'] ?? '', $operation === 'delete' ? 1 : 0);
        $revision = $this->requestNumber($_POST['revision'] ?? '', 0, 4294967294);
        if ($id === false || $revision === false || ($id === 0) !== ($revision === 0)) {
            return [$this->displayError($this->getTranslator()->trans('Invalid or expired settings request.', [], 'Modules.Jooimvatmanager.Admin')), null, ''];
        }
        $record = $id > 0 ? $store->load($shop, $id) : null;
        $stale = $this->displayError($this->getTranslator()->trans('The draft profile changed. Reload the list and try again.', [], 'Modules.Jooimvatmanager.Admin'));
        if ($id > 0 && ($record === null || $record['revision'] !== $revision)) {
            return [$stale, null, ''];
        }
        if ($operation === 'delete') {
            return $store->delete($shop, $id, $employee, $revision) ? ['', null, 'deleted'] : [$stale, null, ''];
        }

        $key = $_POST['creation_key'] ?? '';
        if ($id === 0 && (!is_string($key) || !preg_match('/\A[0-9a-f]{32}\z/D', $key))) {
            return [$this->displayError($this->getTranslator()->trans('Invalid or expired settings request.', [], 'Modules.Jooimvatmanager.Admin')), null, ''];
        }
        try {
            $profile = $form->read($_POST, $record['profile'] ?? MerchantProfile::empty());
        } catch (InvalidArgumentException $error) {
            $message = $this->displayError(match ($error->getMessage()) {
                MerchantVatRegistry::INVALID_NUMBER => $this->getTranslator()->trans('Enter a VAT number in the format used by the selected country.', [], 'Modules.Jooimvatmanager.Admin'),
                ProfileForm::INVALID_DISPATCH_VAT => $this->getTranslator()->trans('To verify a dispatch VAT number, enter one eligible warehouse with its postcode and use the VAT number issued for that territory.', [], 'Modules.Jooimvatmanager.Admin'),
                default => $this->getTranslator()->trans('Check the selections and complete each row you added.', [], 'Modules.Jooimvatmanager.Admin'),
            });
            $input = ($_POST['vat_form_end'] ?? null) === '1' ? $_POST : null;
            return [$message, $page->editor($record, $input, $id > 0 ? '' : $key, $form), ''];
        }
        if (($_POST['jooim_vat_verify'] ?? null) === '1') {
            if ($profile['vatNumber'] === '' && $profile['dispatchVatNumber'] === '') {
                $message = $this->displayError($this->getTranslator()->trans('Enter a VAT number before checking it.', [], 'Modules.Jooimvatmanager.Admin'));
                return [$message, $page->editor($record, $_POST, $id > 0 ? '' : $key, $form), ''];
            }
            if ($profile['vatNumber'] !== '') {
                $profile['vatCheck'] = MerchantVatRegistry::check($profile['seatCountry'], $profile['vatNumber']);
            }
            if ($profile['dispatchVatNumber'] !== '') {
                $territory = MerchantProfile::dispatchTerritory($profile['warehouses']);
                $profile['dispatchVatCheck'] = MerchantVatRegistry::check($territory === 'GB-NIR' ? 'XI' : $territory, $profile['dispatchVatNumber']);
            }
        }
        if ($id === 0) {
            $store->create($shop, $employee, $key, $profile);
        } elseif (!$store->save($shop, $id, $employee, $revision, $profile)) {
            return [$stale, null, ''];
        }
        return ['', null, 'saved'];
    }

    private function requestNumber(mixed $value, int $min, int $max = 4294967295): int|false
    {
        return is_string($value)
            ? filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]])
            : false;
    }
}
