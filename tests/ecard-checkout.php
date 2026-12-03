<?php

use Joobox\VatManager\Infrastructure\EcardCheckout;

require __DIR__ . '/../src/Infrastructure/EuCheckout.php';
require __DIR__ . '/../src/Infrastructure/EcardCheckout.php';
define('_DB_PREFIX_', 'fixture_');
define('_DB_NAME_', 'fixture');

final class Validate
{
    public static function isLoadedObject(object $object): bool { return (int) $object->id > 0; }
}
final class Cart
{
    public function __construct(public int $id) {}
    public function getOrderTotal(): float { throw new RuntimeException('Callback must not recalculate a cart.'); }
}
final class Currency
{
    public int $precision = 2;
    public string $iso_code_num = '978';
    public function __construct(public int $id) {}
}
final class Context
{
    public function __construct(public object $shop) {}
}
final class OrderState
{
    public bool $deleted = false, $paid, $logable, $invoice;
    public function __construct(public int $id)
    {
        $this->paid = $this->logable = $this->invoice = $id === 2;
    }
}
final class Order
{
    public static int $state = 10;
    public static float $total = 105.0;
    public static array $payments = [];
    public int $id_cart = 6, $id_shop = 1, $id_currency = 7, $current_state;
    public string $module = 'ecardvub';
    public float $total_paid_tax_incl, $total_paid_tax_excl;
    public function __construct(public int $id)
    {
        $this->current_state = self::$state;
        $this->total_paid_tax_incl = $this->total_paid_tax_excl = self::$total;
    }
    public function getOrderPaymentCollection(): array { return self::$payments; }
    public function addOrderPayment(float $amount, string $method, string $reference, Currency $currency): bool
    {
        self::$payments[] = (object) ['transaction_id' => $reference, 'id_currency' => $currency->id, 'amount' => $amount];
        return true;
    }
}
final class OrderHistory
{
    public static int $changes = 0;
    public int $id_order;
    public function changeIdOrderState(int $state, Order $order, bool $usePayment): void
    {
        if ($state === 2 && (!$usePayment || count(Order::$payments) !== 1)) {
            throw new RuntimeException('Paid state requires exactly one existing payment');
        }
        Order::$state = $state;
        ++self::$changes;
    }
    public function addWithemail(): bool { return true; }
}
final class Db
{
    public static array $decision = ['payment' => 'ecardvub', 'amount' => '105.000000'];
    public static function getInstance(): self { return new self(); }
    public function getValue(string $query, bool $cache): string|bool
    {
        if (str_starts_with($query, 'SELECT decision')) {
            return Db::$decision ? json_encode(Db::$decision, JSON_THROW_ON_ERROR) : false;
        }
        return true;
    }
    public function update(string $table, array $fields, string $where): bool
    {
        if ($table !== 'jooim_vat_checkout_audit' || $where !== 'id_shop = 1 AND id_cart = 6 AND id_order = 91') {
            return false;
        }
        self::$decision = json_decode($fields['decision'], true, 16, JSON_THROW_ON_ERROR);
        return true;
    }
}
function pSQL(string $value): string { return $value; }

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
    ++$GLOBALS['checks'];
}

$GLOBALS['checks'] = 0;
$key = bin2hex(random_bytes(16)) . '|test\\';
$nonce = bin2hex(random_bytes(10));
$gateway = (object) [
    'version' => '1.7.8', 'ORDER_METHOD' => 'before', 'DEBUG' => '0', 'HASHALG' => 'ver2', 'STORETYPE' => '3d_pay_hosting',
    'TRANTYPE' => 'Auth', 'PAYURL' => 'https://testsecurepay.eway2pay.com/fim/est3dgate', 'CLIENTID' => '00042', 'PWD' => $key,
    'STATUS_AWAITING' => 10, 'STATUS_OK' => 2, 'STATUS_DECLINED' => 11, 'STATUS_FAIL' => 12, 'displayName' => 'Card test',
];
$context = new Context((object) ['id' => 1]);
check(EcardCheckout::configured($gateway), 'Official test endpoint and eligible settings');
$defaults = clone $gateway;
unset($defaults->DEBUG);
$defaults->HASHALG = 'Ver2';
check(EcardCheckout::configured($defaults), 'The licensed module leaves DEBUG unset for zero and installs the Ver2 spelling');
foreach (['ORDER_METHOD' => 'after', 'DEBUG' => '1', 'HASHALG' => 'ver3', 'STATUS_AWAITING' => 2, 'PAYURL' => 'https://unrelated.invalid/'] as $name => $value) {
    $changed = clone $gateway;
    $changed->$name = $value;
    check(!EcardCheckout::configured($changed), 'Reject incompatible gateway configuration ' . $name);
}
check(EcardCheckout::amount('105.010000') === '105.01' && EcardCheckout::amount('105.010001') === null, 'No rounding of the approved amount');
check(EcardCheckout::record(new Order(91), $gateway, '105.00', $nonce, '978'), 'Store the nonce and native order snapshot');
check(!EcardCheckout::record(new Order(91), $gateway, '105.00', $nonce, '978'), 'A second outbound attempt cannot replace the first');
$attempt = Db::$decision['ecard'];
$approved = [
    'clientid' => '00042', 'oid' => '91', 'AuthCode' => 'ABCDEF', 'ProcReturnCode' => '00', 'Response' => 'Approved',
    'rnd' => $nonce, 'amount' => '105.00', 'currency' => '978', 'ReturnOid' => '91',
];
$standardNames = ['clientid', 'oid', 'AuthCode', 'ProcReturnCode', 'Response', 'rnd'];
$sign = static function (array $fields, array $names, string $delimiter = '|') use ($key): array {
    $escaped = static fn (string $value): string => addcslashes($value, '\\|');
    $values = implode('|', array_map(static fn (string $name): string => $escaped($fields[$name]), $names));
    return $fields + ['HASHPARAMS' => implode($delimiter, $names), 'HASHPARAMSVAL' => $values,
        'HASH' => base64_encode(hash('sha512', $values . '|' . $escaped($key), true))];
};
$reply = $sign($approved, $standardNames);
check(EcardCheckout::verifiedResult($reply, $key, 91, $attempt) === 'paid', 'Accept the authenticated bank fields for the exact saved attempt');
check(EcardCheckout::verifiedResult($sign($approved + ['md' => 'fixture|3D'], [...$standardNames, 'md'], ':'), $key, 91, $attempt) === 'paid',
    'Check escaped fields in the documented 3-D Secure response');
foreach (['amount' => '104.99', 'currency' => '840', 'Response' => 'Declined', 'rnd' => str_repeat('0', 20), 'ReturnOid' => '92', 'oid' => '092', 'HASH' => ''] as $name => $value) {
    check(EcardCheckout::verifiedResult(array_replace($reply, [$name => $value]), $key, 91, $attempt) === null, 'Reject changed ' . $name);
}
check(EcardCheckout::verifiedResult($sign($approved, array_values(array_diff($standardNames, ['rnd']))), $key, 91, $attempt) === null, 'Nonce must be authenticated');
check(EcardCheckout::verifiedResult($sign(array_replace($approved, ['ProcReturnCode' => '99']), $standardNames), $key, 91, $attempt) === null,
    'A contradictory approved result is rejected even with a valid signature');
check(EcardCheckout::handleReturn(91, $gateway, $context, $reply, 'GET') === 400, 'Bank callback requires POST');
check(EcardCheckout::handleReturn(91, $gateway, new Context((object) ['id' => 2]), $reply, 'POST') === 400, 'An order from another shop cannot be changed');
Order::$total = 106.0;
check(EcardCheckout::handleReturn(91, $gateway, $context, $reply, 'POST') === 409 && !Order::$payments, 'A changed native order total needs reconciliation');
Order::$total = 105.0;
check(EcardCheckout::handleReturn(91, $gateway, $context, $reply, 'POST') === 200 && Order::$state === 2 && count(Order::$payments) === 1,
    'A verified callback captures the saved amount without repricing the cart');
check(EcardCheckout::handleReturn(91, $gateway, $context, $reply, 'POST') === 200 && OrderHistory::$changes === 1 && count(Order::$payments) === 1,
    'A duplicate callback cannot record a duplicate payment');
$declined = $sign(array_replace($approved, ['Response' => 'Declined', 'ProcReturnCode' => '05', 'AuthCode' => '']), $standardNames);
check(EcardCheckout::handleReturn(91, $gateway, $context, $declined, 'POST') === 409 && Order::$state === 2, 'A late decline cannot undo a paid order');
Order::$state = 10;
Order::$payments = [];
check(EcardCheckout::handleReturn(91, $gateway, $context, $declined, 'POST') === 200 && Order::$state === 11 && !Order::$payments,
    'An authenticated decline stays unpaid');
Db::$decision = [];
check(EcardCheckout::handleReturn(91, $gateway, $context, [], 'POST') === null, 'Ordinary eCard payments use the vendor callback');
echo 'PASS: ' . $GLOBALS['checks'] . " eCard VÚB protocol and order checks\n";
