<?php

declare(strict_types=1);

namespace Doctrine\DBAL {
    class Connection
    {
        public \PDO $pdo;
        public function __construct()
        {
            $this->pdo = new \PDO('sqlite::memory:', null, null, [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]);
            $this->pdo->exec('CREATE TABLE ps_jooim_vat_profile (id_shop INTEGER PRIMARY KEY, revision INTEGER, profile TEXT)');
            $this->pdo->exec('CREATE TABLE ps_jooim_vat_profile_audit (id_shop INTEGER, revision INTEGER, id_employee INTEGER,
                changed_at TEXT, PRIMARY KEY (id_shop, revision))');
        }
        public function fetchAssociative(string $sql, array $parameters)
        {
            if (str_contains($sql, 'information_schema.COLUMNS')) {
                $known = ['ps_jooim_vat_profile', 'ps_jooim_vat_profile_audit'];
                if (!in_array($parameters[0], $known, true)) {
                    throw new \RuntimeException('Unexpected table');
                }
                $columns = $this->pdo->query('PRAGMA table_info(' . $parameters[0] . ')')->fetchAll(\PDO::FETCH_ASSOC);
                return in_array($parameters[1], array_column($columns, 'name'), true) ? ['COLUMN_NAME' => $parameters[1]] : false;
            }
            $query = $this->pdo->prepare($sql);
            $query->execute($parameters);
            return $query->fetch(\PDO::FETCH_ASSOC);
        }
        public function fetchAllAssociative(string $sql, array $parameters): array
        {
            $query = $this->pdo->prepare($sql);
            $query->execute($parameters);
            return $query->fetchAll(\PDO::FETCH_ASSOC);
        }
        public function executeStatement(string $sql, array $parameters = []): int
        {
            // Translate the two MySQL ALTER statements while preserving the original fixture rows.
            if (str_starts_with($sql, 'ALTER TABLE `ps_jooim_vat_profile`')) {
                if (!str_contains($sql, 'AUTO_INCREMENT') || !str_contains($sql, 'UNIQUE KEY shop_creation')) {
                    throw new \RuntimeException('Incomplete profile migration');
                }
                $this->pdo->exec('ALTER TABLE ps_jooim_vat_profile RENAME TO previous_profile');
                $this->pdo->exec('CREATE TABLE ps_jooim_vat_profile (
                    id_profile INTEGER PRIMARY KEY AUTOINCREMENT, id_shop INTEGER, revision INTEGER, profile TEXT,
                    creation_key TEXT, UNIQUE(id_shop, creation_key))');
                $this->pdo->exec('INSERT INTO ps_jooim_vat_profile (id_shop, revision, profile)
                    SELECT id_shop, revision, profile FROM previous_profile');
                $this->pdo->exec('DROP TABLE previous_profile');
                return 0;
            }
            if (str_starts_with($sql, 'ALTER TABLE `ps_jooim_vat_profile_audit`')) {
                if (!str_contains($sql, 'PRIMARY KEY (id_shop, id_profile, revision)')) {
                    throw new \RuntimeException('Incomplete audit migration');
                }
                $this->pdo->exec('ALTER TABLE ps_jooim_vat_profile_audit RENAME TO previous_audit');
                $this->pdo->exec('CREATE TABLE ps_jooim_vat_profile_audit (
                    id_shop INTEGER, id_profile INTEGER DEFAULT 0, revision INTEGER, id_employee INTEGER,
                    changed_at TEXT, PRIMARY KEY (id_shop, id_profile, revision))');
                $this->pdo->exec('INSERT INTO ps_jooim_vat_profile_audit (id_shop, revision, id_employee, changed_at)
                    SELECT id_shop, revision, id_employee, changed_at FROM previous_audit');
                $this->pdo->exec('DROP TABLE previous_audit');
                return 0;
            }
            $query = $this->pdo->prepare($sql);
            $query->execute($parameters);
            return $query->rowCount();
        }
        public function lastInsertId(): string
        {
            return $this->pdo->lastInsertId();
        }
        public function transactional(callable $run): mixed
        {
            $this->pdo->beginTransaction();
            try {
                $result = $run();
                $this->pdo->commit();
                return $result;
            } catch (\Throwable $error) {
                $this->pdo->rollBack();
                throw $error;
            }
        }
    }
}

namespace PrestaShop\PrestaShop\Adapter {
    class SymfonyContainer
    {
        public static $store;
        public static function getInstance() { return new self(); }
        public function get($service)
        {
            if ($service !== 'doctrine') {
                throw new \RuntimeException('Unexpected service');
            }
            return $this;
        }
        public function getConnection() { return self::$store; }
    }
}

namespace Joobox\VatManager\Infrastructure {
    final class VatRegistryFixture
    {
        public static array $requests = [];
    }
    function curl_init($url)
    {
        if ($url !== 'https://ec.europa.eu/taxation_customs/vies/services/checkVatService') {
            throw new \RuntimeException('Unexpected network request');
        }
        return (object) ['url' => $url, 'options' => []];
    }
    function curl_setopt_array($handle, array $options)
    {
        $handle->options = $options;
        return true;
    }
    function curl_exec($handle)
    {
        VatRegistryFixture::$requests[] = $handle->options[CURLOPT_POSTFIELDS];
        $request = end(VatRegistryFixture::$requests);
        if (!preg_match('~<v:countryCode>(SK|FR|CZ|XI)</v:countryCode><v:vatNumber>([0-9]+)</v:vatNumber>~', $request, $matches)) {
            throw new \RuntimeException('Unexpected fixture VAT number');
        }
        [, $issuer, $number] = $matches;
        $response = '<env:Envelope xmlns:env="http://schemas.xmlsoap.org/soap/envelope/"><env:Body>'
            . '<checkVatResponse xmlns="urn:ec.europa.eu:taxud:vies:services:checkVat:types"><countryCode>' . $issuer . '</countryCode>'
            . '<vatNumber>' . $number . '</vatNumber><valid>' . ($issuer === 'CZ' && $number === '00000002' ? 'false' : 'true') . '</valid></checkVatResponse></env:Body></env:Envelope>';
        return ($handle->options[CURLOPT_WRITEFUNCTION])($handle, $response) === strlen($response);
    }
    function curl_getinfo($handle, $type)
    {
        return 200;
    }
}

namespace PrestaShop\PrestaShop\Adapter\Presenter\Cart {
    final class CartPresenter
    {
        public function present(\Cart $cart, bool $separateGifts): array
        {
            return ['total' => $cart->getOrderTotal(true, \Cart::BOTH), 'minimalPurchaseRequired' => false];
        }
    }
}

namespace PrestaShop\PrestaShop\Core\Grid\Column\Type {
    final class DataColumn
    {
        public string $name;
        public array $options;
        public function __construct(public readonly string $id) {}
        public function setName(string $name): self { $this->name = $name; return $this; }
        public function setOptions(array $options): self { $this->options = $options; return $this; }
    }
}

namespace {
    use Doctrine\DBAL\Connection;
    use Joobox\VatManager\Infrastructure\GithubReleaseCheck;
    use Joobox\VatManager\Infrastructure\MerchantProfile;
    use Joobox\VatManager\Infrastructure\ShopProfileStore;
    use Joobox\VatManager\Infrastructure\VatRegistryFixture;
    use Joobox\VatManager\Infrastructure\EuCheckout;
    use Joobox\VatManager\Admin\ProfileForm;
    use PrestaShop\PrestaShop\Adapter\SymfonyContainer;

    define('_PS_VERSION_', $argv[1] ?? '8.0.0');
    define('_DB_PREFIX_', 'ps_');
    define('_DB_NAME_', 'synthetic_vat_fixture');
    define('_COOKIE_KEY_', bin2hex(random_bytes(32)));

    final class Shop
    {
        public const CONTEXT_SHOP = 1;
        public static $mode = self::CONTEXT_SHOP;
        public static $multishop = true;
        public static function getContext() { return self::$mode; }
        public static function isFeatureActive() { return self::$multishop; }
    }
    final class Tools
    {
        public static string $redirect = '';
        public static function getAdminTokenLite($name) { return 'synthetic-csrf-token'; }
        public static function redirectAdmin($url) { self::$redirect = $url; }
        public static function ps_round($value, $precision) { return round($value, $precision); }
    }
    final class Configuration
    {
        public static array $values = [];
        public static bool $failWrite = false;
        public static array $shopValues = [
            1 => ['PS_SHOP_COUNTRY_ID' => 3, 'PS_COUNTRY_DEFAULT' => 1, 'PS_CURRENCY_DEFAULT' => 7, 'PS_TIMEZONE' => 'Europe/Prague'],
            2 => ['PS_COUNTRY_DEFAULT' => 1, 'PS_CURRENCY_DEFAULT' => 9, 'PS_TIMEZONE' => 'Europe/London'],
        ];
        public static function get($key, $language = null, $group = null, $shop = null) { return self::$shopValues[$shop ?? 0][$key] ?? false; }
        public static function hasKey($key, $language = null, $group = null, $shop = null)
        {
            return isset(self::$shopValues[$shop ?? 0][$key]);
        }
        public static function updateValue($key, $value, $html = false, $group = null, $shop = null)
        {
            if (self::$failWrite) {
                return false;
            }
            self::$shopValues[$shop ?? 0][$key] = $value;
            return true;
        }
        public static function getGlobalValue($key) { return self::$values[$key] ?? false; }
        public static function updateGlobalValue($key, $value) { self::$values[$key] = $value; }
    }
    final class Country
    {
        public int $id;
        public string $iso_code;
        public string $name;

        public function __construct(int $id, int $language)
        {
            $this->id = $id === 3 ? 3 : 0;
            $this->iso_code = $this->id ? 'CZ' : '';
            $this->name = $this->id ? 'Czechia' : '';
        }

        public static function getIsoById(int $id): string
        {
            return [1 => 'SK', 2 => 'FR', 3 => 'CZ', 5 => 'GB'][$id] ?? '';
        }

        public static function getCountries($language, $active, $states, $listStates)
        {
            return [
                1 => ['id_country' => 1, 'iso_code' => 'SK', 'name' => 'Slovakia'],
                2 => ['id_country' => 2, 'iso_code' => 'FR', 'name' => 'France'],
                4 => ['id_country' => 4, 'iso_code' => 'CA', 'name' => 'Canada'],
                5 => ['id_country' => 5, 'iso_code' => 'GB', 'name' => 'United Kingdom'],
            ];
        }
    }
    final class Hook
    {
        public static array $modules = [];
        public static function getIdByName($hook) { return $hook; }
        public static function getModulesFromHook($hook) { return self::$modules[$hook] ?? []; }
    }
    class FrontController
    {
        public array $errors = [];
        public ?string $redirect = null;
        public function redirectWithNotifications(string $url): void { $this->redirect = $url; }
    }
    class OrderController extends FrontController
    {
        public function __construct(private object $checkout) {}
        public function getCheckoutProcess(): object { return $this->checkout; }
    }
    class ModuleFrontController extends FrontController { public $module; }
    class Fixture_Adapted_CardPaymentModuleFrontController extends ModuleFrontController {}
    class Fixture_Adapted_CardValidationModuleFrontController extends ModuleFrontController {}
    class EcardvubPaymentModuleFrontController extends ModuleFrontController {}
    class Ps_WirepaymentValidationModuleFrontController extends ModuleFrontController {}
    class Ps_CheckpaymentValidationModuleFrontController extends ModuleFrontController {}
    class Ps_CashondeliveryValidationModuleFrontController extends ModuleFrontController {}
    class OrderState
    {
        public bool $deleted = false, $paid, $logable, $invoice;
        public function __construct(public int $id) { $this->paid = $this->logable = $this->invoice = $id === 2; }
    }
    class Validate
    {
        public static function isLoadedObject(object $object): bool { return (int) $object->id > 0; }
    }
    class Cart
    {
        public const ONLY_PRODUCTS = 1, ONLY_SHIPPING = 2, ONLY_DISCOUNTS = 3, BOTH = 4;
        public int $id = 6, $id_shop = 1, $id_customer = 2, $id_currency = 7, $id_guest = 9, $id_lang = 1;
        public ?Module $taxModule = null;
        public int $id_address_delivery = 11, $id_address_invoice = 12, $id_carrier = 13;
        public bool $ordered = false, $virtual = false, $gift = false;
        public string $delivery_option = '{"11":"13,"}';
        public function getDeliveryOption(...$parameters): array { return [11 => '13,']; }
        public function getPackageList(): array { return [11 => [['id_warehouse' => 1]]]; }
        public function isVirtualCart() { return $this->virtual; }
        public float $gross = 100.0, $net = 100.0;
        public function OrderExists() { return $this->ordered; }
        public static function resetStaticCache(): void {}
        public function getOrderTotal($withTax, $type)
        {
            $exempt = $this->taxModule !== null && $this->taxModule->hookTaxManager(['address' => new Address($this->id_address_delivery)]);
            return $withTax && !$exempt ? $this->gross : $this->net;
        }
        public function getProducts(bool $refresh): array
        {
            return [['id_shop' => 1, 'id_product' => 8, 'id_product_attribute' => 2, 'cart_quantity' => 1,
                'total_wt' => $this->getOrderTotal(true, self::ONLY_PRODUCTS)]];
        }
    }
    class Order
    {
        public int $id = 100, $id_cart = 6, $id_shop = 1, $id_currency = 7;
        public int $id_address_delivery = 11, $id_address_invoice = 12, $id_carrier = 13;
        public string $module = EuCheckout::COD;
        public float $total_paid_tax_incl = 103.5, $total_paid_tax_excl = 103.5;
        public function __construct(int $id = 100) { $this->id = $id; }
    }
    function pSQL(string $value): string { return addslashes($value); }
    // The total including tax is part of the checkout checksum in PrestaShop 8 and 9.
    class CartChecksum
    {
        public function __construct(private AddressChecksum $addresses) {}
        public function generateChecksum($cart)
        {
            if (class_exists('CartChecksumCore', false)) {
                return (new CartChecksumCore($this->addresses))->generateChecksum($cart);
            }
            return sha1(serialize([$cart->id_customer, $cart->id_guest, $cart->id_address_delivery,
                $cart->id_address_invoice, $cart->getProducts(true)]));
        }
    }
    class AddressChecksum
    {
        public function generateChecksum(Address $address): string { return (string) $address->id; }
    }
    interface TaxManagerInterface {}
    class Product { public static function flushPriceCache(): void {} }
    class TaxManagerFactory { public static function resetStaticCache(): void {} }
    class Cache { public static function clean(string $pattern): void {} }
    final class Address
    {
        public static array $records = [];
        public int $id_customer = 2, $id_state = 0, $id_country;
        public string $postcode, $company, $vat_number;
        public bool $deleted = false;

        public function __construct(public int $id)
        {
            [$this->id_country, $this->postcode, $this->company, $this->vat_number] = self::$records[$id];
        }
    }
    class Context
    {
        public Cart $cart;
        public object $shop, $currency, $customer, $cookie, $controller, $link;
        public static function getContext() { return new self(); }
        public function getComputingPrecision() { return 2; }
    }
    final class Carrier
    {
        public const PS_CARRIERS_ONLY = 1;
        public static array $rows = [];
        public bool $active = true, $deleted = false, $is_module = false, $shipping_external = false;
        public int $id_reference = 28;
        public function __construct(public int $id) {}
        public static function getCarriers(...$params) { return self::$rows; }
    }
    final class Currency
    {
        public static function getCurrenciesByIdShop($shop)
        {
            return $shop === 1 ? [
                ['id_currency' => 7, 'iso_code' => 'EUR', 'name' => 'Euro', 'deleted' => '0'],
                ['id_currency' => 8, 'iso_code' => 'CZK', 'name' => 'Czech koruna', 'deleted' => '0'],
                ['id_currency' => 10, 'iso_code' => 'GBP', 'name' => 'Pound sterling', 'deleted' => '1'],
            ] : [['id_currency' => 9, 'iso_code' => 'USD', 'name' => 'US dollar', 'deleted' => '0']];
        }
    }
    final class Db
    {
        public static array $sql = [];
        public static bool $failWrite = false;
        public static ?string $invoiceDecision = null;
        public static ?string $reviewedAt = null;
        public static array $checkoutSession = [];
        public static function getInstance() { return new self(); }
        public function getRow(string $statement, bool $cache): array|false
        {
            return SymfonyContainer::$store->fetchAssociative($statement, []);
        }
        public function executeS(string $statement, bool $array, bool $cache): array
        {
            if (!str_contains($statement, 'FROM `ps_cart_product` cp')) {
                throw new \RuntimeException('Unexpected fixture query');
            }
            return [['id_shop' => 1, 'id_address_delivery' => 11, 'is_virtual' => 0, 'cache_is_pack' => 0,
                'product_ecotax' => 0, 'combination_ecotax' => 0]];
        }
        public function getValue(string $statement, bool $cache): ?string
        {
            if (str_starts_with($statement, 'SELECT checkout_session_data ')) {
                return json_encode(self::$checkoutSession, JSON_THROW_ON_ERROR);
            }
            if (str_starts_with($statement, 'SELECT GET_LOCK(') || str_starts_with($statement, 'SELECT RELEASE_LOCK(')) {
                return '1';
            }
            if (str_starts_with($statement, 'SELECT reviewed_at FROM')) {
                return str_contains($statement, 'WHERE id_shop = 1 AND id_order = 100') ? self::$reviewedAt : null;
            }
            if (str_contains($statement, 'id_cart = 6 AND id_order = 101')) {
                return null;
            }
            if (!str_contains($statement, 'WHERE id_shop = 1 AND id_cart = 6 AND id_order = 100')) {
                throw new \RuntimeException('Unexpected invoice query scope');
            }
            return self::$invoiceDecision;
        }
        public function execute($statement)
        {
            self::$sql[] = $statement;
            if (self::$failWrite) {
                return false;
            }
            if (str_starts_with($statement, 'INSERT INTO `ps_jooim_vat_order_review`')
                && str_contains($statement, 'WHERE id_shop = 1 AND id_cart = 6 AND id_order = 100')) {
                self::$reviewedAt ??= '2026-12-03 15:10:00';
            }
            return true;
        }
    }
    #[\AllowDynamicProperties]
    class Module
    {
        public static array $available = [];
        public static function isEnabled($name) { return isset(self::$available[$name]); }
        public static function getPaymentModules(): array { return Hook::$modules['paymentOptions'] ?? []; }
        public static function getInstanceByName($name) { return self::$available[$name] ?? false; }
        public $context;
        public $_path = '/modules/jooim_vat_manager/';
        public $hooks = [];
        public $installed = false;
        public function __construct()
        {
            $link = new class {
                public function getModuleLink($name, $entry, $parameters, $ssl) {
                    return 'https://test.invalid/module/' . $name . '/' . $entry . ($parameters ? '?' . http_build_query($parameters) : '');
                }
                public function getPageLink($controller, $ssl) { return 'https://test.invalid/' . $controller; }
                public function getAdminLink($controller, $withToken, $route, $query) {
                    return '/admin/index.php?controller=' . $controller . '&configure=' . $query['configure'];
                }
            };
            $this->context = (object) ['link' => $link, 'shop' => (object) ['id' => 1, 'id_shop_group' => 1], 'language' => (object) ['id' => 1], 'employee' => new class {
                public $id = 10;
                public $edit = true;
                public $shops = [1, 2];
                public function can($action, $area) {
                    return ($area === 'AdminOrders' && $action === 'view')
                        || ($this->edit && $action === 'edit' && in_array($area, ['AdminOrders', 'AdminModulesSf'], true));
                }
                public function hasAuthOnShop($shop) { return in_array($shop, $this->shops, true); }
            }];
        }
        public function getTranslator(): object
        {
            return new class {
                public function trans(string $source, array $parameters, string $domain, ?string $locale = null): string
                {
                    if (!in_array($domain, ['Modules.Jooimvatmanager.Admin', 'Modules.Jooimvatmanager.Shop'], true)) {
                        throw new \RuntimeException('Unexpected translation domain');
                    }
                    return strtr($source, $parameters);
                }
            };
        }
        public function install() { $this->installed = true; return true; }
        public function uninstall() { $this->installed = false; return true; }
        public function registerHook($hook) { array_push($this->hooks, ...(array) $hook); return true; }
        public function isRegisteredInHook($hook) { return in_array($hook, $this->hooks, true); }
        public function getPermission($name) { return $name === 'configure'; }
        public function displayError($message) { return $message; }
        public function displayConfirmation($message) { return $message; }
    }

    require __DIR__ . '/../jooim_vat_manager.php';

    function check(bool $ok, string $test): void
    {
        if (!$ok) {
            throw new \RuntimeException($test);
        }
        ++$GLOBALS['checks'];
    }

    $GLOBALS['checks'] = 0;
    $module = new Jooim_vat_manager();
    check($module->ps_versions_compliancy === ['min' => '8.0.0', 'max' => '9.99.99'], 'Module declares version bounds');
    if (($argv[2] ?? '') === '--unsupported') {
        check(!$module->install() && !Db::$sql && !$module->hooks, 'Unsupported platform rejected before schema changes or hooks');
        check(str_contains($module->getContent(), 'outside the module target range'), 'Unsupported platform cannot open settings');
        echo 'PASS: unsupported platform contract ' . _PS_VERSION_ . "\n";
        exit(0);
    }
    SymfonyContainer::$store = new Connection();
    $db = SymfonyContainer::$store;
    check($module->install() && count(Db::$sql) === 4, 'Module installs profile and checkout evidence schema');
    check(in_array('displayFooter', $module->hooks, true) && in_array('actionTaxManager', $module->hooks, true) && !$module->hookTaxManager([]), 'Disabled module leaves native taxes unchanged');

    $old = array_replace(MerchantProfile::empty(), [
        'entity' => 'legacy-entity', 'legalName' => 'Legacy & Co', 'seatCountry' => 'NO', 'reportingCurrency' => 'USD',
        'warehouses' => [['id' => 'legacy-warehouse', 'country' => 'GB', 'region' => 'GB-NIR']],
    ]);
    $db->executeStatement('INSERT INTO ps_jooim_vat_profile VALUES (?, ?, ?)', [1, 2, json_encode($old, JSON_THROW_ON_ERROR)]);
    $db->executeStatement('INSERT INTO ps_jooim_vat_profile_audit VALUES (?, ?, ?, ?)', [1, 2, 10, '2026-01-01 00:00:00']);
    $store = new ShopProfileStore($db, _DB_PREFIX_);

    Configuration::$values['JOOIM_VAT_GITHUB_RELEASE'] = json_encode(['version' => '1.00.01', 'status' => 'ok', 'checked' => time()]);
    $html = $module->getContent();
    check(str_contains($html, 'PrestaShop taxes are disabled for this shop.'), 'The current shop tax blocker appears before activation');
    Configuration::$shopValues[1]['PS_TAX'] = '1';
    Module::$available = ['fixture_card' => new stdClass()];
    Hook::$modules['paymentOptions'] = [['name' => 'fixture_card']];
    check(str_contains($module->getContent(), 'value="fixture_card" disabled'), 'Active card without a VAT adapter is listed as unavailable');
    Hook::$modules['paymentOptions'] = [];
    check(str_contains($module->getContent(), 'No compatible payment method is available.'), 'Missing compatible payment methods are reported');
    Module::$available = ['ps_wirepayment' => new class {
        public function isRegisteredInHook($hook) { return $hook === 'paymentOptions'; }
        public function checkCurrency(Cart $cart): bool { return true; }
    }];
    Configuration::$shopValues[1]['PS_OS_BANKWIRE'] = '10';
    Hook::$modules['paymentOptions'] = [['name' => 'ps_wirepayment'], ['name' => 'fixture_disabled_card']];
    check(!str_contains($module->getContent(), 'value="fixture_disabled_card"'), 'Disabled modules are excluded from the payment list');
    Configuration::$shopValues[1]['VATNUMBER_MANAGEMENT'] = '1';
    check(str_contains($module->getContent(), 'Another VAT calculation feature is active.'), 'Legacy VAT conflict is reported');
    unset(Configuration::$shopValues[1]['VATNUMBER_MANAGEMENT']);
    check(str_contains($html, 'Enable EU business checkout for this shop') && !str_contains($html, 'name="vat_checkout_enabled" value="1" checked'), 'Checkout setup defaults to disabled');
    check(str_contains($html, 'A new module version is available.')
        && str_contains($html, 'Last checked') && str_contains($html, 'Source code ZIP') && str_contains($html, 'Check now'),
        'Standard update panel shows cached release and controls');
    check(strpos($html, 'jb-support') < strpos($html, 'jb-updates')
        && strpos($html, 'jb-updates') < strpos($html, 'jb-heading')
        && strpos($html, 'jb-heading') < strpos($html, 'jb-tabs'), 'Portfolio panel and heading order');
    check(str_contains($html, 'views/css/portfolio-admin.css?v=')
        && str_contains($html, 'logo.png?v=') && str_contains($html, 'width="64" height="64"'),
        'Shared portfolio stylesheet and module logo are linked');
    check(str_contains($html, '<div class="jb-update-metadata"><p>Current module version: 1.00.00</p><p>Latest version on GitHub: 1.00.01</p>')
        && preg_match('/<p>Last checked: [0-9-]+ [0-9:]+ UTC<\/p>/', $html)
        && str_contains($html, '<p class="jb-update-status" role="status"><strong>')
        && str_contains($html, '<button class="btn btn-default" type="submit">Check now</button>')
        && !str_contains($html, 'alert-info') && !str_contains($html, 'Open GitHub Releases'),
        'GA4 presentation uses compact metadata, UTC, a plain status and one secondary action');
    foreach ([
        'ok' => 'The module is up to date.',
        'missing_assets' => 'The release has no installation ZIP and SHA-256 assets.',
        'unavailable' => 'No public release is available yet, or the repository is not publicly accessible.',
        'error' => 'Unable to verify the latest version from GitHub.',
    ] as $status => $text) {
        Configuration::$values['JOOIM_VAT_GITHUB_RELEASE'] = json_encode([
            'version' => $status === 'ok' || $status === 'missing_assets' ? '1.00.00' : '', 'status' => $status, 'checked' => time(),
        ]);
        check(str_contains($module->getContent(), $text), 'Release panel distinguishes ' . $status);
    }
    Configuration::$values['JOOIM_VAT_GITHUB_RELEASE'] = json_encode(['version' => '1.00.01', 'status' => 'ok', 'checked' => time()]);
    check(str_contains($html, 'Legacy &amp; Co') && str_contains($html, 'jooim-vat-table')
        && !str_contains($html, 'Save draft profile'), 'Default view renders an escaped table and preserves the legacy profile');
    $legacy = $store->all(1)[0];
    check($legacy['revision'] === 2 && $store->all(2) === []
        && (int) $db->pdo->query('SELECT id_profile FROM ps_jooim_vat_profile_audit')->fetchColumn() === 0,
        'Legacy migration keeps profile revision and audit history');
    $store->upgradeLegacySchema();
    check(count($store->all(1)) === 1, 'Migration is repeatable');

    $_GET = ['vat_tab' => 'manual'];
    $html = $module->getContent();
    check(str_contains($html, 'Profile fields') && str_contains($html, 'Shop time zone')
        && str_contains($html, 'Describe where the goods leave from') && str_contains($html, 'The seller dropdown is empty')
        && str_contains($html, 'On the payment step, check the recalculated total')
        && str_contains($html, 'Review VAT-exempt orders') && !str_contains($html, 'jooim-vat-table'),
        'Manual walks through the warehouse, checkout troubleshooting, test purchase, and order review');
    $cached = Configuration::$values['JOOIM_VAT_GITHUB_RELEASE'];
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_POST = ['jooim_vat_action' => 'refresh', 'token' => 'synthetic-csrf-token', 'shop' => '1'];
    $module->getContent();
    check(Configuration::$values['JOOIM_VAT_GITHUB_RELEASE'] === $cached
        && str_contains(Tools::$redirect, 'vat_tab=manual'), 'Refresh reuses recent cache and preserves the active tab');
    $_POST = [];
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_GET = ['vat_view' => 'new'];
    $html = $module->getContent();
    preg_match('/name="creation_key" value="([a-f0-9]{32})"/', $html, $creation);
    check(isset($creation[1]) && str_contains($html, 'Save draft profile') && !str_contains($html, 'jooim-vat-table'),
        'New profile has a separate empty form');

    check(str_contains($html, '<option value="CZ" selected>Czechia</option>')
        && str_contains($html, '<option value="EUR" selected>Euro (EUR)</option>')
        && str_contains($html, 'id="vat-timezone" class="form-control" value="Europe/Prague" readonly')
        && !str_contains($html, 'Pound sterling') && !str_contains($html, 'name="entity"') && !str_contains($html, '<textarea'),
        'New form uses contact country, shop currency and time zone without technical fields');
    check(str_contains($html, 'name="vatNumber"') && str_contains($html, 'Save and verify VAT number')
        && strpos($html, 'Save draft profile') < strpos($html, 'Save and verify VAT number'),
        'Optional VAT field and explicit verification action are shown');
    check(substr_count($html, 'data-vat-group') === 3 && str_contains($html, 'type="date"')
        && str_contains($html, '<option value="CA:ON">Ontario</option>') && str_contains($html, 'NOR') === false,
        'Optional sections expose friendly location, scheme and date controls');

    $_GET = [];
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $valid = [
        'jooim_vat_action' => 'save', 'token' => 'synthetic-csrf-token', 'shop' => '1', 'profile_id' => '0',
        'revision' => '0', 'creation_key' => $creation[1], 'vat_form_end' => '1', 'entity' => 'ignored-fixture', 'legalName' => 'Example & Co',
        'seatCountry' => 'SK', 'reportingCurrency' => 'EUR', 'timezone' => 'Europe/Bratislava',
        'vatNumber' => 'sk 000 000 0000', 'vatCheck' => ['status' => 'confirmed', 'checkedAt' => 1],
        'establishments' => [['id' => '', 'name' => '', 'location' => '']],
        'warehouses' => [['id' => '', 'name' => 'Belfast warehouse', 'location' => 'GB:GB-NIR']],
        'registrations' => [['id' => '', 'location' => 'CA:ON', 'scheme' => 'GST_HST', 'from' => '2025-01-01', 'until' => '']],
    ];
    foreach (['token' => 'bad-token', 'shop' => '2', 'revision' => '2', 'creation_key' => 'invalid'] as $field => $value) {
        $_POST = array_replace($valid, [$field => $value]);
        $module->getContent();
        check(count($store->all(1)) === 1, 'Reject invalid ' . $field);
    }
    $_POST = array_replace($valid, ['registrations' => [['id' => '', 'location' => 'CA', 'scheme' => 'GST_HST', 'from' => '', 'until' => '']]]);
    $html = $module->getContent();
    check(count($store->all(1)) === 1 && str_contains($html, 'Check the selections')
        && str_contains($html, 'Example &amp; Co') && !str_contains($html, 'jooim-vat-table'),
        'Invalid input stays in the editor and does not change the stored profiles');
    foreach (['seatCountry' => 'XX', 'reportingCurrency' => 'USD', 'vat_form_end' => ''] as $field => $value) {
        $_POST = array_replace($valid, [$field => $value]);
        check(str_contains($module->getContent(), 'Check the selections') && count($store->all(1)) === 1, 'Reject invalid native form field ' . $field);
    }
    $_POST = array_replace($valid, ['vatNumber' => '', 'jooim_vat_verify' => '1']);
    check(str_contains($module->getContent(), 'Enter a VAT number before checking it.') && !VatRegistryFixture::$requests,
        'Verification without a number leaves the profile and registry untouched');
    $_POST = array_replace($valid, ['vatNumber' => 'DE000000000']);
    check(str_contains($module->getContent(), 'Enter a VAT number in the format used by the selected country.') && !VatRegistryFixture::$requests,
        'Wrong-country numbers are rejected before contacting a registry');
    $_POST = $valid;
    $module->context->employee->edit = false;
    $module->getContent();
    check(count($store->all(1)) === 1, 'Reject missing edit permission');
    $module->context->employee->edit = true;
    $module->context->employee->shops = [2];
    $module->getContent();
    check(count($store->all(1)) === 1, 'Reject foreign shop');
    $module->context->employee->shops = [1, 2];
    Shop::$mode = 0;
    $module->getContent();
    check(count($store->all(1)) === 1, 'Reject global multishop save');
    Shop::$mode = Shop::CONTEXT_SHOP;
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $module->getContent();
    check(count($store->all(1)) === 1, 'Reject non-POST update');

    $_SERVER['REQUEST_METHOD'] = 'POST';
    $html = $module->getContent();
    $records = $store->all(1);
    check(count($records) === 2 && str_starts_with($records[0]['profile']['entity'], 'entity-')
        && str_contains(Tools::$redirect, 'vat_result=saved'), 'Authorized creation adds a separate profile');
    $created = $records[0]['profile'];
    check($created['vatNumber'] === 'SK0000000000' && $created['vatCheck'] === [] && !VatRegistryFixture::$requests,
        'Ordinary save normalizes the number and neither sends it nor accepts a client-supplied result');
    check($created['timezone'] === 'Europe/Prague' && $created['seatCountry'] === 'SK'
        && $created['reportingCurrency'] === 'EUR' && $created['establishments'] === [],
        'Shop timezone is authoritative and blank optional rows are omitted');
    check($created['warehouses'][0]['name'] === 'Belfast warehouse' && $created['warehouses'][0]['region'] === 'GB-NIR'
        && $created['registrations'][0]['region'] === 'ON' && $created['registrations'][0]['until'] === '',
        'Friendly rows round-trip stable country regions and dates');
    $id = (string) $records[0]['id'];
    $module->getContent();
    check(count($store->all(1)) === 2 && $store->all(2) === [], 'Repeated request cannot create a duplicate and does not affect another shop');

    $_POST = [];
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_GET = ['vat_view' => 'edit', 'vat_profile' => $id];
    $html = $module->getContent();
    check(str_contains($html, 'Edit profile') && str_contains($html, 'Example &amp; Co') && !str_contains($html, 'jooim-vat-table'),
        'Edit loads the selected profile in a dedicated form');
    check(str_contains($html, 'Belfast warehouse') && str_contains($html, '<option value="CA:ON" selected>Ontario</option>'),
        'Editor reloads saved rows and valid selections');
    $_GET['vat_profile'] = (string) $legacy['id'];
    $html = $module->getContent();
    check(str_contains($html, '<option value="NO" selected>NO (Saved value)</option>')
        && str_contains($html, '<option value="USD" selected>USD (Saved value)</option>')
        && str_contains($html, 'value="legacy-warehouse"') && !str_contains($html, 'legacy-entity'),
        'Saved legacy choices and identifiers survive without exposing the entity reference');
    $_GET['vat_profile'] = $id;
    $module->context->shop->id = 2;
    check(!str_contains($module->getContent(), 'Example &amp; Co'), 'Cannot read a foreign profile by ID');
    $_POST = array_replace($valid, ['shop' => '2', 'profile_id' => $id, 'revision' => '1']);
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $module->getContent();
    check($store->all(2) === [] && $store->load(1, (int) $id)['revision'] === 1, 'Cannot write a foreign profile by ID');

    $module->context->shop->id = 1;
    $edited = array_replace($valid, [
        'profile_id' => $id, 'revision' => '1', 'legalName' => 'Edited & Co',
        'warehouses' => [['id' => $created['warehouses'][0]['id'], 'name' => 'Updated warehouse', 'location' => 'GB:GB-NIR']],
        'registrations' => [], 'jooim_vat_verify' => '1',
    ]);
    $_POST = array_replace($edited, ['warehouses' => [['id' => 'legacy-warehouse', 'name' => 'Invalid', 'location' => 'SK']]]);
    check(str_contains($module->getContent(), 'Check the selections') && $store->load(1, (int) $id)['revision'] === 1,
        'Cannot reuse an identifier from a different profile');
    $_POST = array_replace($edited, ['vat_form_end' => '', 'warehouses' => []]);
    check(str_contains($module->getContent(), 'Belfast warehouse') && $store->load(1, (int) $id)['revision'] === 1,
        'Truncated input restores original rows without changing the saved profile');
    $_POST = $edited;
    $module->getContent();
    check($store->load(1, (int) $id)['profile']['legalName'] === 'Edited & Co'
        && $store->load(1, $legacy['id'])['profile']['legalName'] === 'Legacy & Co', 'Edit updates only the selected profile');
    $editedProfile = $store->load(1, (int) $id)['profile'];
    check($editedProfile['vatCheck']['status'] === 'confirmed' && count(VatRegistryFixture::$requests) === 1
        && str_contains(VatRegistryFixture::$requests[0], '<v:countryCode>SK</v:countryCode>')
        && str_contains($module->getContent(), 'VIES confirmed the number for EU cross-border VAT'),
        'Explicit authorized verification uses the country, stores the result and displays the official scope');
    $form = new ProfileForm(1, 0, 1);
    check($form->read(array_replace($valid, ['vatNumber' => 'SK0000000001']), $editedProfile)['vatCheck'] === []
        && $form->read($valid, $editedProfile)['vatCheck'] === $editedProfile['vatCheck'],
        'Changing the number invalidates prior verification while an unchanged number keeps the result');
    check($editedProfile['entity'] === $created['entity'] && $editedProfile['warehouses'][0]['id'] === $created['warehouses'][0]['id']
        && $editedProfile['warehouses'][0]['name'] === 'Updated warehouse' && $editedProfile['registrations'] === [],
        'An edit preserves identifiers and can remove a registration');
    $module->getContent();
    check($store->load(1, (int) $id)['revision'] === 2 && count(VatRegistryFixture::$requests) === 1, 'Reject stale edit before another lookup');

    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_POST = [];
    $_GET = ['vat_view' => 'delete', 'vat_profile' => $id];
    $html = $module->getContent();
    check(str_contains($html, 'Delete draft profile?') && $store->load(1, (int) $id) !== null, 'GET opens confirmation without deleting');
    $_GET = [];
    $html = $module->getContent();
    check(str_contains($html, 'data-vat-delete-dialog') && str_contains($html, 'data-vat-delete="' . $id . '"')
        && str_contains($html, 'icon-pencil') && str_contains($html, 'icon-trash'), 'List includes accessible edit and delete controls');
    $_POST = ['jooim_vat_action' => 'delete', 'token' => 'synthetic-csrf-token', 'shop' => '1', 'profile_id' => $id, 'revision' => '1'];
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $module->getContent();
    check($store->load(1, (int) $id) !== null, 'Reject a stale delete confirmation');
    $_POST['revision'] = '2';
    $module->getContent();
    check($store->load(1, (int) $id) === null && count($store->all(1)) === 1
        && str_contains(Tools::$redirect, 'vat_result=deleted'), 'Confirmed deletion removes only the chosen profile');
    check((int) $db->pdo->query('SELECT COUNT(*) FROM ps_jooim_vat_profile_audit')->fetchColumn() === 4, 'Retains old audit and one row per new mutation');

    $_POST = [];
    $_GET = [];
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $verifiedWithoutWarehouse = array_replace(MerchantProfile::empty(), [
        'entity' => 'fixture-dispatch', 'legalName' => 'Fixture & Dispatch', 'seatCountry' => 'SK', 'reportingCurrency' => 'EUR',
        'vatNumber' => 'SK0000000000', 'vatCheck' => ['status' => 'confirmed', 'checkedAt' => time()],
    ]);
    $store->create(1, 10, str_repeat('b', 32), $verifiedWithoutWarehouse);
    $profileWithIssue = $store->all(1)[0];
    $profileId = $profileWithIssue['id'];
    Module::$available['fixture_card'] = new stdClass();
    Hook::$modules['paymentOptions'][] = ['name' => 'fixture_card'];
    $html = $module->getContent();
    check(str_contains($html, '<th scope="row">Fixture &amp; Dispatch</th>')
        && str_contains($html, 'The profile is missing the warehouse') && str_contains($html, 'value="fixture_card" disabled')
        && str_contains($html, 'name="vat_checkout_profile" class="form-control" disabled')
        && !str_contains($html, '<option value="' . $profileId . '"'),
        'A verified profile without a warehouse appears with a reason in the table and is absent from the disabled dropdown');
    check(strpos($html, 'Checkout readiness') < strpos($html, 'name="vat_checkout_profile"')
        && str_contains($html, 'No profiles ready for checkout'), 'The profile table precedes the checkout form and the empty selector explains the blocker');
    check(str_contains($html, 'vat_view=edit&amp;vat_profile=' . $profileId . '&amp;vat_section=warehouses#vat-warehouses'),
        'The warehouse blocker links directly to the affected profile and section');
    $_GET = ['vat_view' => 'edit', 'vat_profile' => (string) $profileId, 'vat_section' => 'warehouses'];
    $html = $module->getContent();
    check((bool) preg_match('/<details id="vat-warehouses"[^>]+ open>/', $html), 'The linked warehouse section opens in the editor');
    check(!preg_match('/<details id="vat-establishments"[^>]+ open>/', $html), 'The shortcut opens only the relevant section');
    check((bool) preg_match('/<details id="vat-warehouses"[^>]+ open>.*?<div data-vat-rows><div class="jooim-vat-editor-row"/s', $html)
        && str_contains($html, 'name="warehouses[0][postcode]"'), 'A missing warehouse opens with a visible first row and postcode input');
    $registryRequests = count(VatRegistryFixture::$requests);
    $_GET = [];
    $_POST = [
        'jooim_vat_action' => 'save', 'token' => 'synthetic-csrf-token', 'shop' => '1', 'profile_id' => (string) $profileId,
        'revision' => (string) $profileWithIssue['revision'], 'vat_form_end' => '1', 'legalName' => 'Fixture & Dispatch',
        'seatCountry' => 'SK', 'reportingCurrency' => 'EUR', 'vatNumber' => 'SK0000000000',
        'warehouses' => [['id' => '', 'name' => 'Fixture warehouse', 'location' => 'SK']],
    ];
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $module->getContent();
    $completed = $store->load(1, $profileId)['profile'];
    check($completed['warehouses'][0]['country'] === 'SK' && $completed['vatCheck'] === $verifiedWithoutWarehouse['vatCheck']
        && count(VatRegistryFixture::$requests) === $registryRequests, 'Adding the warehouse keeps the existing VIES result without a new lookup');
    $_POST = [];
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $dispatchCreateKey = str_repeat('c', 32);
    $frDispatch = array_replace($valid, [
        'creation_key' => $dispatchCreateKey, 'legalName' => 'Canadian seller',
        'seatCountry' => 'CA', 'vatNumber' => '000000000RT0001', 'dispatchVatNumber' => 'FR00000000001',
        'warehouses' => [['id' => '', 'name' => 'Paris warehouse', 'location' => 'FR', 'postcode' => '75001']],
        'dispatchVatCheck' => ['status' => 'confirmed', 'checkedAt' => time()],
    ]);
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_POST = array_replace($frDispatch, ['dispatchVatNumber' => 'SK0000000000']);
    check(str_contains($module->getContent(), 'To verify a dispatch VAT number, enter one eligible warehouse'),
        'A dispatch registration from the wrong country shows a targeted configuration error');
    $_POST = $frDispatch;
    $module->getContent();
    $frRecord = array_values(array_filter($store->all(1), static fn ($row) => $row['profile']['legalName'] === 'Canadian seller'))[0];
    check($frRecord['profile']['dispatchVatCheck'] === [] && !EuCheckout::sellerEligible($frRecord['profile'], time()),
        'An unverified foreign dispatch VAT number cannot be approved by submitting registry fields');
    $frDispatch['profile_id'] = (string) $frRecord['id'];
    $frDispatch['revision'] = (string) $frRecord['revision'];
    $frDispatch['warehouses'][0]['id'] = $frRecord['profile']['warehouses'][0]['id'];
    $_POST = $frDispatch + ['jooim_vat_verify' => '1'];
    $module->getContent();
    $frRecord = $store->load(1, $frRecord['id']);
    check(EuCheckout::sellerEligible($frRecord['profile'], time())
        && str_contains(end(VatRegistryFixture::$requests), '<v:countryCode>FR</v:countryCode>')
        && $frRecord['profile']['vatCheck'] === [], 'Separate dispatch verification checks the French number in VIES');
    $frDispatch['revision'] = (string) $frRecord['revision'];
    $_POST = array_replace($frDispatch, ['dispatchVatNumber' => 'FR00000000002']);
    $module->getContent();
    $frRecord = $store->load(1, $frRecord['id']);
    check($frRecord['profile']['dispatchVatCheck'] === [] && !EuCheckout::sellerEligible($frRecord['profile'], time()),
        'Changing the dispatch VAT number invalidates its verification');
    $_POST = [];
    $_SERVER['REQUEST_METHOD'] = 'GET';
    Module::$available['fixture_adapted_card'] = new class {
        public string $displayName = 'Card & Co';
        public function jooimVatCheckoutController(int $version): ?string { return $version === 1 ? 'payment' : null; }
        public function supportsJooimVatCheckout(Cart $cart): bool { return true; }
    };
    Hook::$modules['paymentOptions'][] = ['name' => 'fixture_adapted_card'];
    $html = $module->getContent();
    check(str_contains($html, '<option value="' . $profileId . '">Fixture &amp; Dispatch</option>')
        && str_contains($html, 'Ready for checkout') && !str_contains($html, '<option value="' . $frRecord['id'] . '"')
        && str_contains($html, 'Verify VAT number') && str_contains($html, 'Card &amp; Co'),
        'A complete profile and a compatible card module can be selected');

    Carrier::$rows = [['id_reference' => 28, 'name' => 'Fixture carrier', 'is_module' => false, 'shipping_external' => false]];
    $settingsForm = [
        'jooim_vat_action' => 'checkout', 'token' => 'synthetic-csrf-token', 'shop' => '1',
        'vat_checkout_enabled' => '1', 'vat_checkout_attest' => '1', 'vat_checkout_profile' => (string) $profileId,
        'vat_checkout_carrier' => '28', 'vat_checkout_payments' => ['ps_wirepayment', 'fixture_adapted_card'],
    ];
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_POST = array_replace($settingsForm, ['vat_checkout_carrier' => '']);
    $html = $module->getContent();
    check(str_contains($html, 'Select a carrier for deliveries to EU businesses.')
        && str_contains($html, '<option value="' . $profileId . '" selected>Fixture &amp; Dispatch</option>')
        && str_contains($html, 'name="vat_checkout_attest" value="1" checked'), 'Missing carrier gives a specific error and keeps the selected seller and confirmation');
    check(!EuCheckout::settings(1, 1)['profile'], 'An invalid submission does not write checkout settings');
    $_POST = array_replace($settingsForm, ['vat_checkout_profile' => '']);
    $html = $module->getContent();
    check(str_contains($html, 'Select a seller profile before enabling the VAT exemption.')
        && str_contains($html, '<option value="28" selected>Fixture carrier</option>'), 'Missing profile keeps the selected carrier');
    $_POST = array_replace($settingsForm, ['vat_checkout_attest' => '']);
    $html = $module->getContent();
    check(str_contains($html, 'Confirm the dispatch conditions before enabling the VAT exemption.')
        && str_contains($html, '<option value="28" selected>Fixture carrier</option>'), 'Missing confirmation retains the choices');
    $_POST = array_replace($settingsForm, ['vat_checkout_carrier' => '29']);
    check(str_contains($module->getContent(), 'The selected carrier is unavailable.'), 'The administrator can distinguish a missing carrier from a stale one');

    foreach ([[], ['fixture_card'], ['fixture_adapted_card', ['nested']]] as $paymentInput) {
        $_POST = array_replace($settingsForm, ['vat_checkout_payments' => $paymentInput]);
        $html = $module->getContent();
        check(str_contains($html, 'Choose at least one compatible payment method.') || str_contains($html, 'A selected payment method is unavailable'),
            'Missing, unsupported and malformed payment choices cannot activate checkout');
    }
    Configuration::$shopValues[1]['VATNUMBER_MANAGEMENT'] = '1';
    $_POST = $settingsForm;
    $module->getContent();
    $draft = EuCheckout::settings(1, 1);
    check($draft['profile'] === $profileId && $draft['carrier'] === 28 && $draft['confirmed'] === true && $draft['enabled'] === false
        && str_contains(Tools::$redirect, 'vat_result=checkout_draft'), 'Valid choices survive tax conflicts as a disabled draft');
    check(EuCheckout::settings(2, 1)['profile'] === 0, 'Saving a checkout draft does not affect a second shop');
    $_POST = [];
    $_GET = ['vat_result' => 'checkout_draft'];
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $html = $module->getContent();
    check(str_contains($html, 'Checkout settings saved as a draft. VAT exemption is disabled.')
        && str_contains($html, '<option value="28" selected>Fixture carrier</option>')
        && str_contains($html, 'name="vat_checkout_attest" value="1" checked')
        && !str_contains($html, 'name="vat_checkout_enabled" value="1" checked'), 'Reloading the draft preserves selections and truthfully shows that exemption is off');
    unset(Configuration::$shopValues[1]['VATNUMBER_MANAGEMENT']);
    $_GET = [];
    check(str_contains($module->getContent(), 'Checkout settings are saved as a draft.') && EuCheckout::settings(1, 1)['enabled'] === false,
        'Resolving a tax conflict does not silently activate the draft');

    $_POST = $settingsForm;
    $_SERVER['REQUEST_METHOD'] = 'POST';
    Configuration::$failWrite = true;
    $html = $module->getContent();
    check(str_contains($html, 'Unable to save the checkout settings. Try again.')
        && str_contains($html, '<option value="28" selected>Fixture carrier</option>')
        && EuCheckout::settings(1, 1) === $draft, 'A failed configuration write preserves both the input on screen and the saved draft');
    Configuration::$failWrite = false;
    $module->getContent();
    check(EuCheckout::settings(1, 1)['enabled'] && EuCheckout::settings(1, 1)['payments'] === ['fixture_adapted_card', 'ps_wirepayment']
        && str_contains(Tools::$redirect, 'vat_result=checkout_saved'), 'Bank and card activate together while an unrelated card module is enabled');
    $module->getContent();
    $html = $module->getContent();
    check(str_contains($html, 'value="fixture_adapted_card" checked') && str_contains($html, 'value="ps_wirepayment" checked'),
        'Both payment choices survive reloading the settings');
    $_POST = array_replace($settingsForm, ['vat_checkout_payments' => ['fixture_adapted_card']]);
    $module->getContent();
    check(EuCheckout::settings(1, 1)['enabled'] && EuCheckout::settings(1, 1)['payments'] === ['fixture_adapted_card'],
        'A supported card can be the sole payment for exempt orders');
    $cod = new class {
        public string $displayName = 'JOObox COD';
        public bool $available = true;
        public function jooimVatCheckoutController(int $version): ?string { return $version === 2 ? 'payment' : null; }
        public function supportsJooimVatCheckout(Cart $cart): bool { return true; }
        public function jooimVatCodQuoteAvailable(Cart $cart): bool { return $this->available; }
    };
    Module::$available[EuCheckout::COD] = $cod;
    Module::$available['ecardvub'] = (object) ['displayName' => 'Card payment'];
    Hook::$modules['paymentOptions'][] = ['name' => EuCheckout::COD];
    Hook::$modules['paymentOptions'][] = ['name' => 'ecardvub'];
    $_POST = array_replace($settingsForm, ['vat_checkout_payments' => [EuCheckout::COD, EuCheckout::WIRE, 'fixture_adapted_card']]);
    $module->getContent();
    check(EuCheckout::settings(1, 1)['payments'] === ['fixture_adapted_card', EuCheckout::COD, EuCheckout::WIRE],
        'A configured shop can select bank transfer, card and COD together');
    $html = $module->getContent();
    check(str_contains($html, 'value="jooim_cash_on_delivery" checked') && str_contains($html, 'value="ecardvub" disabled')
        && str_contains($html, '<code>ecardvub</code>'), 'COD is selectable and the unsupported card module is identified by its technical name');
    $_POST = array_diff_key($settingsForm, ['vat_checkout_enabled' => true, 'vat_checkout_carrier' => true]);
    $module->getContent();
    check(EuCheckout::settings(1, 1)['enabled'] === false && EuCheckout::settings(1, 1)['carrier'] === 28,
        'Turning off checkout keeps the last saved selections even if the carrier is unavailable');
    Configuration::$shopValues[1][EuCheckout::CONFIG] = json_encode(['profile' => $profileId, 'revision' => 2, 'carrier' => 28]);
    check(EuCheckout::settings(1, 1)['enabled'] && EuCheckout::settings(1, 1)['confirmed'] && EuCheckout::settings(1, 1)['payments'] === ['ps_wirepayment'],
        'A previously activated legacy configuration retains bank transfer');

    $checkoutContext = new Context();
    $checkoutContext->cart = new Cart();
    $checkoutContext->shop = (object) ['id' => 1, 'id_shop_group' => 1];
    $checkoutContext->customer = (object) ['id' => 2];
    $checkoutContext->currency = (object) ['id' => 7];
    $checkoutContext->cookie = (object) ['jooim_vat_check' => ''];
    Address::$records = [11 => [1, '811 01', '', ''], 12 => [1, '811 02', 'Slovak company', 'SK0000000000']];
    $frDispatch['revision'] = (string) $frRecord['revision'];
    $_POST = $frDispatch + ['jooim_vat_verify' => '1'];
    $module->getContent();
    $_POST = array_replace($settingsForm, ['vat_checkout_profile' => $frDispatch['profile_id'], 'vat_checkout_payments' => ['fixture_adapted_card']]);
    $module->getContent();
    $savedForeignCheckout = EuCheckout::settings(1, 1);
    check($savedForeignCheckout['enabled'] && $savedForeignCheckout['profile'] === (int) $frDispatch['profile_id'],
        'Back Office activates checkout for a Canadian seller with a French warehouse');
    $quoteRoute = EuCheckout::route($checkoutContext, $routeIssue);
    check($quoteRoute !== null && $routeIssue === null && $quoteRoute['origin'] === 'FR'
        && $quoteRoute['destination'] === 'SK' && $quoteRoute['sellerVat'] === 'FR00000000001'
        && $quoteRoute['buyerVat'] === 'SK0000000000', 'Checkout carries the real French origin and Slovak destination into the quote');
    check(EuCheckout::record($quoteRoute, '100.00', 'fixture_adapted_card') && str_contains(end(Db::$sql), 'EU-VAT-138'),
        'A French dispatch records the intra-Community legal basis');
    Address::$records[11] = [2, '75011', '', ''];
    check(EuCheckout::route($checkoutContext, $routeIssue) === null && $routeIssue === 'domestic_delivery',
        'Changing delivery to the dispatch territory restores normal checkout tax treatment');
    Address::$records = [11 => [5, 'BT1 1AA', '', ''], 12 => [5, 'BT1 1AA', 'Northern Ireland company', 'XI000000001']];
    $checkoutContext->cookie->jooim_vat_check = '';
    $niRoute = EuCheckout::route($checkoutContext, $routeIssue);
    check($niRoute !== null && $niRoute['destination'] === 'GB-NIR'
        && str_contains(end(VatRegistryFixture::$requests), '<v:countryCode>XI</v:countryCode>'),
        'EU delivery to Northern Ireland verifies XI and preserves the distinct territory');
    Address::$records[11] = [5, 'SW1A 1AA', '', ''];
    check(EuCheckout::route($checkoutContext, $routeIssue) === null,
        'Changing delivery to Great Britain stops the EU exemption even with a verified XI number');
    Db::$invoiceDecision = json_encode(['legalBasis' => 'EU-VAT-138', 'sellerVat' => $quoteRoute['sellerVat'], 'buyerVat' => $quoteRoute['buyerVat']]);
    check(EuCheckout::invoiceDecision(new Order())['legalBasis'] === 'EU-VAT-138',
        'The invoice reads the stored legal basis from the exact order, cart and shop');
    $_POST = [];

    $cardEntry = new Fixture_Adapted_CardPaymentModuleFrontController();
    $cardEntry->module = (object) ['name' => 'fixture_adapted_card'];
    $savedCheckout = Configuration::$shopValues[1][EuCheckout::CONFIG];
    $module->hooks = array_values(array_diff($module->hooks, ['actionFrontControllerSetVariables']));
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_POST = array_replace($settingsForm, ['vat_checkout_payments' => [EuCheckout::WIRE]]);
    $module->getContent();
    check(in_array('actionFrontControllerSetVariables', $module->hooks, true),
        'Saving an existing enabled configuration registers the new hook for the shop');

    $wire = new Ps_WirepaymentValidationModuleFrontController();
    $wire->module = (object) ['name' => EuCheckout::WIRE];
    $guestModule = new Jooim_vat_manager();
    $guestModule->context = $checkoutContext;
    $checkoutContext->link = $module->context->link;
    $checkoutContext->customer->is_guest = true;
    $checkoutContext->cart->taxModule = $guestModule;
    $checkoutContext->cart->gross = 123.0;
    $checkoutContext->controller = new OrderController(new class {
        public function hasErrors(): bool { return false; }
        public function getDataToPersist(): array { return Db::$checkoutSession; }
    });
    Address::$records = [11 => [3, '110 00', '', ''], 12 => [3, '110 01', 'Czech company', 'CZ00000001']];
    $checkoutContext->cookie->jooim_vat_check = '';
    Db::$checkoutSession = [
        'checkout-personal-information-step' => ['step_is_complete' => true],
        'checkout-addresses-step' => ['step_is_complete' => true],
        'checkout-delivery-step' => ['step_is_complete' => true],
    ];
    $presentation = ['cart' => ['total' => 123.0]];
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_POST = ['confirmDeliveryOption' => '1'];
    if (in_array('actionCarrierProcess', $module->hooks, true)) {
        $guestModule->hookActionCarrierProcess(['cart' => $checkoutContext->cart]);
    }
    $taxedChecksum = EuCheckout::checksum($checkoutContext->cart);
    Db::$checkoutSession['checksum'] = $taxedChecksum;
    check($checkoutContext->cart->getOrderTotal(true, Cart::BOTH) === 123.0,
        'Confirming delivery preserves native pricing while the core saves the guest steps');

    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_POST = [];
    $guestModule->hookActionFrontControllerInitAfter(['controller' => $checkoutContext->controller]);
    check(hash_equals(Db::$checkoutSession['checksum'], EuCheckout::checksum($checkoutContext->cart)),
        'The redirect GET can restore the native checkout session before enabling the exemption');
    $guestModule->hookActionFrontControllerSetVariables(['templateVars' => &$presentation]);
    check($presentation['cart']['total'] === 100.0 && Db::$checkoutSession['checksum'] === $taxedChecksum
        && EuCheckout::checksum($checkoutContext->cart) !== $taxedChecksum,
        'Payment page shows the VAT-exempt total after core session persistence');

    $paymentOptions = [EuCheckout::WIRE => [['action' => $checkoutContext->link->getModuleLink(EuCheckout::WIRE, 'validation', [], true)]]];
    $guestModule->hookActionPresentPaymentOptions(['paymentOptions' => &$paymentOptions]);
    $paymentToken = $paymentOptions[EuCheckout::WIRE][0]['inputs'][EuCheckout::QUOTE]['value'] ?? null;
    check(is_string($paymentToken), 'The refreshed cart displays a signed payment option');
    $paymentModule = new Jooim_vat_manager();
    $paymentModule->context = $checkoutContext;
    $checkoutContext->cart->taxModule = $paymentModule;
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_POST = [EuCheckout::QUOTE => $paymentToken];
    $paymentModule->hookActionFrontControllerInitAfter(['controller' => $wire]);
    check($paymentModule->jooimVatApprovedAmount($checkoutContext->cart, EuCheckout::WIRE) === '100.00'
        && $wire->redirect === null, 'Payment validates the taxed checkout checksum and then the signed exempt amount');

    $retryModule = new Jooim_vat_manager();
    $retryModule->context = $checkoutContext;
    $checkoutContext->cart->taxModule = $retryModule;
    $checkoutContext->cart->gross = 126.0;
    $retryModule->hookActionFrontControllerInitAfter(['controller' => $wire]);
    check($wire->redirect === 'https://test.invalid/order'
        && $retryModule->jooimVatApprovedAmount($checkoutContext->cart, EuCheckout::WIRE) === null,
        'An updated native checkout total requires a fresh payment quote');
    $wire->redirect = null;

    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_POST = [];
    $checkoutContext->cart->gross = 123.0;
    $checkoutContext->cookie->jooim_vat_check = '';
    Address::$records[12][3] = 'CZ00000002';
    $fallbackModule = new Jooim_vat_manager();
    $fallbackModule->context = $checkoutContext;
    $checkoutContext->cart->taxModule = $fallbackModule;
    $presentation = ['cart' => ['total' => 123.0]];
    $fallbackModule->hookActionFrontControllerSetVariables(['templateVars' => &$presentation]);
    check($presentation['cart']['total'] === 123.0 && Db::$checkoutSession['checksum'] === $taxedChecksum,
        'A failed verification leaves the guest checkout steps and ordinary total intact');
    Configuration::$shopValues[1][EuCheckout::CONFIG] = $savedCheckout;
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $cardReturn = new Fixture_Adapted_CardValidationModuleFrontController();
    $cardReturn->module = $cardEntry->module;
    $route = ['buyerCheckedAt' => time(), 'payments' => ['fixture_adapted_card' => 'payment', 'ps_wirepayment' => 'validation']];
    check(EuCheckout::paymentForController($cardEntry, $route['payments']) === 'fixture_adapted_card'
        && EuCheckout::paymentForController($cardReturn, $route['payments']) === null, 'Only the declared card entry can confirm a quote');
    $cart = new Cart();
    $module->context->cart = $cart;
    $options = [
        'fixture_card' => [['action' => 'https://test.invalid/module/fixture_card/payment']],
        'ps_wirepayment' => [['action' => 'https://test.invalid/module/ps_wirepayment/validation']],
        'fixture_adapted_card' => [
            ['action' => 'https://test.invalid/module/fixture_adapted_card/payment', 'inputs' => ['existing' => ['name' => 'existing']]],
            ['action' => 'https://gateway.invalid/module/fixture_adapted_card/payment'],
            ['action' => 'https://test.invalid/module/fixture_adapted_card/payment', 'form' => '<form></form>'],
        ],
    ];
    $ordinaryOptions = $options;
    $module->hookActionPresentPaymentOptions(['paymentOptions' => &$options]);
    check($options === $ordinaryOptions, 'Ordinary checkout continues to offer all its original methods');
    (new ReflectionProperty($module, 'vatRoute'))->setValue($module, $route);
    $module->hookActionPresentPaymentOptions(['paymentOptions' => &$options]);
    check(array_keys($options) === ['ps_wirepayment', 'fixture_adapted_card'] && count($options['fixture_adapted_card']) === 1
        && isset($options['fixture_adapted_card'][0]['inputs']['existing']), 'Exempt checkout keeps the two approved local POST options and their own inputs');
    $cardQuote = $options['fixture_adapted_card'][0]['inputs'][EuCheckout::QUOTE]['value'];
    check(EuCheckout::confirm($cardQuote, $route, $cart, '100.00', 'fixture_adapted_card')
        && !EuCheckout::confirm($cardQuote, $route, $cart, '100.00', 'ps_wirepayment')
        && !EuCheckout::confirm($cardQuote, $route, $cart, '101.00', 'fixture_adapted_card'),
        'A checkout quote is bound to the payment module and amount');

    $ecard = new class {
        public string $name = 'ecardvub', $version = '1.7.8', $displayName = 'Card payment', $ORDER_METHOD = 'before';
        public string $DEBUG = '0', $HASHALG = 'ver2', $STORETYPE = '3d_pay_hosting', $TRANTYPE = 'Auth';
        public string $PAYURL = 'https://testsecurepay.eway2pay.com/fim/est3dgate', $CLIENTID = '42', $PWD;
        public int $STATUS_AWAITING = 10, $STATUS_OK = 2;
        public function jooimVatCheckoutController(int $version): ?string { return $version === 1 ? 'payment' : null; }
        public function supportsJooimVatCheckout(Cart $cart): bool { return true; }
    };
    $ecard->PWD = bin2hex(random_bytes(16));
    Module::$available['ecardvub'] = $ecard;
    check(EuCheckout::paymentChoices(1, 1)['ecardvub']['entry'] === 'payment', 'Patched eCard is available in before-payment mode');
    $ecard->ORDER_METHOD = 'after';
    check(EuCheckout::paymentChoices(1, 1)['ecardvub']['entry'] === null, 'Creating the order after payment does not activate eCard VAT integration');
    $ecard->ORDER_METHOD = 'before';
    $_POST = array_replace($settingsForm, ['vat_checkout_payments' => ['ecardvub', EuCheckout::COD, EuCheckout::WIRE]]);
    $module->getContent();
    check(EuCheckout::settings(1, 1)['payments'] === ['ecardvub', EuCheckout::COD, EuCheckout::WIRE], 'Merchant can save eCard, COD and bank transfer together');
    $ecardEntry = new EcardvubPaymentModuleFrontController();
    $ecardEntry->module = $ecard;
    $route['payments']['ecardvub'] = 'payment';
    (new ReflectionProperty($module, 'vatRoute'))->setValue($module, $route);
    $options = ['ecardvub' => [
        ['action' => 'https://test.invalid/module/ecardvub/payment?process=pay'],
        ['action' => 'https://test.invalid/module/ecardvub/payment'],
    ]];
    $module->hookActionPresentPaymentOptions(['paymentOptions' => &$options]);
    check(EuCheckout::paymentForController($ecardEntry, $route['payments']) === 'ecardvub'
        && count($options['ecardvub']) === 1 && isset($options['ecardvub'][0]['inputs'][EuCheckout::QUOTE]),
        'The eCard quote is attached to the local start action with the fixed payment parameter');

    $cheque = new class {
        public string $name = 'ps_checkpayment', $version = '2.1.0', $displayName = 'Cheque';
        public bool $currencyAllowed = true;
        public function checkCurrency(Cart $cart): bool { return $this->currencyAllowed; }
    };
    $nativeCod = (object) ['name' => 'ps_cashondelivery', 'version' => '2.0.1', 'displayName' => 'PrestaShop COD'];
    Module::$available[EuCheckout::CHEQUE] = $cheque;
    Module::$available[EuCheckout::NATIVE_COD] = $nativeCod;
    Module::$available['ps_checkout'] = (object) ['name' => 'ps_checkout', 'version' => '5.5.8', 'displayName' => 'PrestaShop Checkout'];
    Hook::$modules['paymentOptions'][] = ['name' => EuCheckout::CHEQUE];
    Hook::$modules['paymentOptions'][] = ['name' => EuCheckout::NATIVE_COD];
    Hook::$modules['paymentOptions'][] = ['name' => 'ps_checkout'];
    Configuration::$shopValues[1]['PS_OS_CHEQUE'] = '8';
    Configuration::$values['PS_OS_COD_VALIDATION'] = '9';
    $choices = EuCheckout::paymentChoices(1, 1);
    check($choices[EuCheckout::CHEQUE]['entry'] === 'validation' && $choices[EuCheckout::NATIVE_COD]['entry'] === 'validation',
        'Official offline modules can be selected in the same store');
    foreach (['2.0.0', '2.0.1', '2.0.2', '2.0.3', '2.0.4', '2.0.5'] as $chequeVersion) {
        $cheque->version = $chequeVersion;
        check((EuCheckout::paymentChoices(1, 1)[EuCheckout::CHEQUE]['entry'] !== null) === version_compare(_PS_VERSION_, '9.0.0', '<'),
            'Cheque ' . $chequeVersion . ' is only available on the PrestaShop 8 line');
    }
    $nativeCod->version = '3.0.0';
    $choices = EuCheckout::paymentChoices(1, 1);
    check(($choices[EuCheckout::NATIVE_COD]['entry'] !== null) === version_compare(_PS_VERSION_, '8.2.0', '>='),
        'Official COD 3.0.0 is only available from PrestaShop 8.2');
    $cheque->version = '2.1.0';
    $nativeCod->version = '2.0.1';
    Configuration::$shopValues[1]['PS_OS_CHEQUE'] = '2';
    check(EuCheckout::paymentChoices(1, 1)[EuCheckout::CHEQUE]['entry'] === null, 'Cheque cannot be activated with a paid status');
    Configuration::$shopValues[1]['PS_OS_CHEQUE'] = '8';
    $_POST = array_replace($settingsForm, ['vat_checkout_payments' => [EuCheckout::CHEQUE, EuCheckout::NATIVE_COD, EuCheckout::WIRE]]);
    $module->getContent();
    check(EuCheckout::settings(1, 1)['payments'] === [EuCheckout::NATIVE_COD, EuCheckout::CHEQUE, EuCheckout::WIRE],
        'PrestaShop cheque, COD and bank transfer are saved together');
    $html = $module->getContent();
    check(str_contains($html, 'value="ps_checkout" disabled') && str_contains($html, 'PayPal order and payment confirmation flow'),
        'The unadapted PayPal module shows a specific diagnostic');
    $chequeController = new Ps_CheckpaymentValidationModuleFrontController();
    $chequeController->module = $cheque;
    $codController = new Ps_CashondeliveryValidationModuleFrontController();
    $codController->module = $nativeCod;
    $route['payments'] += [EuCheckout::CHEQUE => 'validation', EuCheckout::NATIVE_COD => 'validation'];
    check(EuCheckout::paymentForController($chequeController, $route['payments']) === EuCheckout::CHEQUE
        && EuCheckout::paymentForController($codController, $route['payments']) === EuCheckout::NATIVE_COD,
        'Only the known offline validation actions receive their method-specific quote');
    (new ReflectionProperty($module, 'vatRoute'))->setValue($module, $route);
    $options = [EuCheckout::CHEQUE => [['action' => 'https://test.invalid/module/ps_checkpayment/validation']],
        EuCheckout::NATIVE_COD => [['action' => 'https://test.invalid/module/ps_cashondelivery/validation']]];
    $module->hookActionPresentPaymentOptions(['paymentOptions' => &$options]);
    $quote = $options[EuCheckout::CHEQUE][0]['inputs'][EuCheckout::QUOTE]['value'];
    check(EuCheckout::confirm($quote, $route, $cart, '100.00', EuCheckout::CHEQUE)
        && !EuCheckout::confirm($quote, $route, $cart, '100.00', EuCheckout::NATIVE_COD),
        'A checkout quote for cheque cannot authorize native COD');

    $route += ['origin' => 'SK', 'cart' => 6, 'shop' => 1, 'customer' => 2, 'currency' => 7, 'deliveryAddress' => 11, 'invoiceAddress' => 12, 'carrier' => 13];
    $route['payments'][EuCheckout::COD] = 'payment';
    check(EuCheckout::paymentOptionsAtCurrentTax($cart, $route['payments']) === $route['payments'], 'An eligible COD rule is preserved on the exempt cart');
    $cod->available = false;
    check(EuCheckout::paymentOptionsAtCurrentTax($cart, [EuCheckout::COD => 'payment']) === []
        && EuCheckout::paymentOptionsAtCurrentTax($cart, $route['payments']) === array_diff_key($route['payments'], [EuCheckout::COD => true]),
        'An unavailable COD rule preserves other methods and can never be the sole exempt method');
    $module->context->currency = (object) ['precision' => 2];
    (new ReflectionProperty($module, 'vatRoute'))->setValue($module, $route);
    (new ReflectionProperty($module, 'vatPayment'))->setValue($module, EuCheckout::COD);
    (new ReflectionProperty($module, 'vatAmount'))->setValue($module, '100.00');
    check($module->jooimVatApprovedAmount($cart, EuCheckout::COD) === '100.00', 'COD receives the approved base amount for this checkout');
    $cart->gross = $cart->net = 105.0;
    check(!$module->jooimVatFinalizeCod($cart, '100.00', 105.0, 4.0), 'COD rejects more than the authorized total and fee');
    $cart->gross = 103.5;
    $cart->net = 100.0;
    check(!$module->jooimVatFinalizeCod($cart, '100.00', 103.5, 4.0), 'COD rejects a cart with tax on the final total');
    $cart->net = 103.5;
    check(!$module->jooimVatFinalizeCod(new Cart(), '100.00', 103.5, 4.0), 'Another cart object cannot amend the signed COD order');
    Db::$failWrite = true;
    check(!$module->jooimVatFinalizeCod($cart, '100.00', 103.5, 4.0), 'An audit storage error stops COD approval');
    Db::$failWrite = false;
    check($module->jooimVatFinalizeCod($cart, '100.00', 103.5, 4.0)
        && str_contains(end(Db::$sql), 'approvedCartAmount') && str_contains(end(Db::$sql), '103.50')
        && str_contains(end(Db::$sql), 'IF(id_order IS NULL'), 'The coupon-adjusted final amount and fee are recorded without overwriting linked orders');
    $order = new Order();
    $module->hookActionValidateOrder(['order' => $order]);
    check(str_contains(end(Db::$sql), 'SET id_order = 100'), 'An exact COD order total links to the VAT audit');

    $_POST = [];
    $_SERVER['REQUEST_METHOD'] = 'GET';
    Db::$invoiceDecision = json_encode(['legalBasis' => 'EU-VAT-138', 'origin' => 'SK', 'destination' => 'CZ',
        'sellerVat' => 'SK0000000000', 'buyerVat' => 'CZ00000001']);
    $vatOrder = ['id_order' => 100];
    $reviewPanel = $module->hookDisplayAdminOrderTop($vatOrder);
    check(str_contains($reviewPanel, 'VAT exempt · Review required') && str_contains($reviewPanel, 'CZ00000001')
        && !str_contains($module->hookDisplayAdminOrderTop(['id_order' => 101]), 'Review required'),
        'A linked order has a pending review by default and an ordinary order is unaffected');
    check(preg_match('/name="jooim_vat_review_token" value="([a-f0-9]{64})"/', $reviewPanel, $csrf) === 1,
        'Order review form has an order-scoped CSRF token');
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_POST = ['jooim_vat_review_token' => 'invalid'];
    $writes = count(Db::$sql);
    check(str_contains($module->hookDisplayAdminOrderTop($vatOrder), 'could not be saved') && count(Db::$sql) === $writes,
        'Invalid CSRF token cannot complete the review');
    $_POST = ['jooim_vat_review_token' => $csrf[1]];
    $module->context->employee->shops = [2];
    check($module->hookDisplayAdminOrderTop($vatOrder) === '' && count(Db::$sql) === $writes,
        'Order reviews respect the employee shop assignment');
    $module->context->employee->shops = [1, 2];
    $module->context->employee->edit = false;
    check(!str_contains($module->hookDisplayAdminOrderTop($vatOrder), 'Mark VAT review complete') && count(Db::$sql) === $writes,
        'Read-only staff can see a pending review but cannot complete it');
    $module->context->employee->edit = true;
    check(str_contains($module->hookDisplayAdminOrderTop($vatOrder), 'VAT exempt · Reviewed')
        && str_contains(end(Db::$sql), 'SELECT id_shop, id_order, 10, UTC_TIMESTAMP()'),
        'Review completion records the employee and timestamp with the linked order');
    $writes = count(Db::$sql);
    check(str_contains($module->hookDisplayAdminOrderTop($vatOrder), '2026-12-03 15:10:00 UTC')
        && count(Db::$sql) === $writes, 'Repeating review preserves the original review record');
    $columns = new class {
        public array $added = [];
        public function addAfter(string $after, object $column): void { $this->added = [$after, $column]; }
    };
    $module->hookActionOrderGridDefinitionModifier(['definition' => new class($columns) {
        public function __construct(private object $columns) {}
        public function getColumns(): object { return $this->columns; }
    }]);
    check($columns->added[0] === 'osname' && $columns->added[1]->name === 'VAT review'
        && !$columns->added[1]->options['sortable'], 'The native order grid shows a separate VAT review column');
    $gridQuery = new class {
        public array $joins = [], $params = [];
        public string $select;
        public function leftJoin(...$join): self { $this->joins[] = $join; return $this; }
        public function addSelect(string $select): self { $this->select = $select; return $this; }
        public function setParameter(string $key, string $value): self { $this->params[$key] = $value; return $this; }
    };
    $module->hookActionOrderGridQueryBuilderModifier(['search_query_builder' => $gridQuery]);
    check(str_contains($gridQuery->joins[0][3], 'id_shop = o.id_shop')
        && str_contains($gridQuery->joins[0][3], 'id_order = o.id_order')
        && str_contains($gridQuery->select, 'jooim_vat_review.id_order IS NULL')
        && $gridQuery->params['jooim_vat_pending'] === 'VAT exempt · Review required', 'Grid joins the matching order and displays review labels');

    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_POST = [];
    Shop::$mode = 0;
    Shop::$multishop = false;
    check(str_contains($module->getContent(), 'Add profile'), 'Single shop permits its contextual shop');

    $release = ['tag_name' => 'v1.00.02', 'draft' => false, 'prerelease' => false, 'assets' => []];
    check(GithubReleaseCheck::interpret(200, json_encode($release)) === ['version' => '1.00.02', 'status' => 'missing_assets'],
        'Reports missing installation assets without losing the checked version');
    $release['assets'] = [
        ['name' => 'jooim_vat_manager-v1.00.02.zip', 'state' => 'uploaded'],
        ['name' => 'jooim_vat_manager-v1.00.02.zip.sha256', 'state' => 'uploaded'],
    ];
    check(GithubReleaseCheck::interpret(200, json_encode($release)) === ['version' => '1.00.02', 'status' => 'ok'],
        'Accepts a stable release with the matching installation ZIP and SHA256');
    $release['prerelease'] = true;
    check(GithubReleaseCheck::interpret(200, json_encode($release))['status'] === 'error'
        && GithubReleaseCheck::interpret(404, '')['status'] === 'unavailable'
        && GithubReleaseCheck::interpret(403, '')['status'] === 'error',
        'Rejects prereleases and distinguishes private/missing releases from other errors');
    echo 'PASS: ' . $GLOBALS['checks'] . ' isolated lifecycle, SQL, and admin assertions on the ' . _PS_VERSION_ . " contract\n";
}
