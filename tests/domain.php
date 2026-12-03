<?php

declare(strict_types=1);

use Joobox\VatManager\Domain\EuVatTerritory;
use Joobox\VatManager\Domain\RulePack;
use Joobox\VatManager\Domain\TaxContext;
use Joobox\VatManager\Domain\TaxDecisionEngine;
use Joobox\VatManager\Infrastructure\EuCheckout;
use Joobox\VatManager\Infrastructure\MerchantProfile;
use Joobox\VatManager\Infrastructure\MerchantVatRegistry;

require __DIR__ . '/../src/bootstrap.php';

function check(bool $valid, string $test): void
{
    if (!$valid) {
        throw new RuntimeException($test);
    }
    ++$GLOBALS['checks'];
}

function context(string $origin, string $destination, string $buyer = 'B2C', string $mode = 'ORDINARY', array $facts = [],
    string $province = '', int $amount = 10000, bool $included = false, string $date = '2026-11-30', int $shop = 1): TaxContext
{
    $currency = ['CA' => 'CAD', 'GB' => 'GBP', 'GB-NIR' => 'GBP', 'NO' => 'NOK'][$destination] ?? 'EUR';
    return new TaxContext($shop, 'fixture-entity', $origin, $destination, $province, $date, 'fixture-goods', $currency, $amount,
        $included, $buyer, $mode, $facts + ['sellerRegistrationRefs' => ['fixture-scheme' => 'fixture-reference']]);
}

function component(string $type, int $ppm, string $base = 'NET'): array
{
    return ['type' => $type, 'ppm' => $ppm, 'base' => $base, 'authority' => 'fixture-authority',
        'legalBasis' => 'https://example.test/fixture-only'];
}

function rule(TaxContext $context, string $treatment, array $components, string $kind = 'TAXED', string $from = '2025-01-01', ?string $until = null): array
{
    return [
        'id' => 'fixture-rule', 'destination' => $context->destination, 'origin' => $context->origin,
        'province' => $context->province, 'category' => $context->category, 'currency' => $context->currency,
        'buyerType' => $context->buyerType, 'treatment' => $treatment, 'bucket' => 'fixture-only',
        'kind' => $kind, 'from' => $from, 'until' => $until, 'legalBasis' => 'https://example.test/fixture-only',
        'invoiceDisclosure' => 'Synthetic test case', 'registrationScheme' => 'fixture-scheme', 'components' => $components,
    ];
}

function evaluate(TaxContext $context, array $rules, ?string $approval = 'fixture-approval'): array
{
    return (new TaxDecisionEngine())->evaluate($context, new RulePack('fixture-revision', 1, 'fixture-entity', $approval, $rules));
}

$GLOBALS['checks'] = 0;
foreach (['B2B', 'B2C'] as $buyer) {
    $context = context('SK', 'SK', $buyer);
    $rule = rule($context, 'DOMESTIC', [component('VAT', 230000)]);
    $decision = evaluate($context, [$rule]);
    check($decision['totalMinor'] === 12300 && $decision['taxMinor'] === 2300, 'Domestic EU VAT');
    check(evaluate($context, [$rule], null)['status'] === 'REVIEW_REQUIRED', 'Unapproved pack prohibited');
    check(evaluate($context, [$rule, $rule])['status'] === 'REVIEW_REQUIRED', 'Ambiguous rules prohibited');
}

$crossBorder = context('SK', 'CZ', 'B2B', 'ORDINARY', [
    'buyerValidation' => 'VALID', 'buyerVatRegion' => 'CZ', 'article138Evidence' => true,
]);
$exemption = rule($crossBorder, 'INTRA_COMMUNITY_EXEMPT', [], 'EXEMPT');
check(evaluate($crossBorder, [$exemption])['kind'] === 'EXEMPT', 'Intra-EU B2B supported with evidence');
foreach (['INVALID', 'UNAVAILABLE', 'TIMEOUT', 'MISMATCH'] as $state) {
    $context = context('SK', 'CZ', 'B2B', 'ORDINARY', ['buyerValidation' => $state, 'buyerVatRegion' => 'CZ', 'article138Evidence' => true]);
    check(evaluate($context, [$exemption])['status'] === 'REVIEW_REQUIRED', 'Failed verification cannot exempt '.$state);
}
$context = context('SK', 'CZ', 'B2B', 'ORDINARY', ['buyerValidation' => 'VALID', 'buyerVatRegion' => 'CZ', 'article138Evidence' => true], shop: 2);
check(evaluate($context, [$exemption])['status'] === 'REVIEW_REQUIRED', 'Cross-shop pack prohibited');
$context = context('SK', 'CZ', 'B2C', 'OSS_UNION');
check(evaluate($context, [rule($context, 'OSS_UNION_DISTANCE', [component('VAT', 210000)])])['taxMinor'] === 2100, 'OSS distance sale');
foreach ([14999, 15000, 15001] as $value) {
    $context = context('GB', 'CZ', 'B2C', 'IOSS', ['consignmentIntrinsicEurMinor' => $value,
        'lowValueGoodsEligible' => true, 'importContextConfirmed' => true]);
    $decision = evaluate($context, [rule($context, 'IOSS', [component('VAT', 210000)])]);
    check($decision['status'] === ($value <= 15000 ? 'READY_FOR_RECONCILIATION' : 'REVIEW_REQUIRED'), 'IOSS boundary');
}

foreach ([13400, 13500, 13600, 16000] as $value) {
    $context = context('SK', 'GB', 'B2C', 'ORDINARY', ['consignmentIntrinsicGbpMinor' => $value,
        'lowValueGoodsEligible' => true, 'importContextConfirmed' => true, 'borderTaxDisclosureConfirmed' => true]);
    $decision = evaluate($context, [rule($context, 'LOW_VALUE_SUPPLY', [component('VAT', 200000)]), rule($context, 'IMPORT', [], 'BORDER_TAX')]);
    check($decision['treatment'] === ($value <= 13500 ? 'LOW_VALUE_SUPPLY' : 'IMPORT'), 'GB consignment threshold');
    check($decision['checkoutCollectedTaxMinor'] === ($value <= 13500 ? 2000 : 0), 'GB checkout/import separation');
}
$context = context('SK', 'GB', 'B2B', 'ORDINARY', ['consignmentIntrinsicGbpMinor' => 13500,
    'lowValueGoodsEligible' => true, 'importContextConfirmed' => true, 'buyerValidation' => 'VALID', 'buyerVatRegion' => 'GB']);
check(evaluate($context, [rule($context, 'LOW_VALUE_REVERSE_CHARGE', [], 'REVERSE_CHARGE')])['kind'] === 'REVERSE_CHARGE', 'GB low-value B2B route');
$context = context('SK', 'GB-NIR', 'B2B', 'ORDINARY', ['buyerValidation' => 'VALID', 'buyerVatRegion' => 'GB-NIR', 'article138Evidence' => true]);
check(evaluate($context, [rule($context, 'INTRA_COMMUNITY_EXEMPT', [], 'EXEMPT')])['kind'] === 'EXEMPT', 'XI goods route to NI');
$context = context('GB', 'GB-NIR', 'B2C', 'ORDINARY', ['ukInternalMovementConfirmed' => true]);
check(evaluate($context, [rule($context, 'UK_INTERNAL', [component('VAT', 200000)])])['treatment'] === 'UK_INTERNAL', 'Separate GB to NI route');

$expectedTaxes = [
    'AB' => ['GST' => 500], 'BC' => ['GST' => 500, 'PST' => 700], 'MB' => ['GST' => 500, 'RST' => 700],
    'NB' => ['HST' => 1500], 'NL' => ['HST' => 1500], 'NS' => ['HST' => 1400], 'NT' => ['GST' => 500],
    'NU' => ['GST' => 500], 'ON' => ['HST' => 1300], 'PE' => ['HST' => 1500], 'QC' => ['GST' => 500, 'QST' => 998],
    'SK' => ['GST' => 500, 'PST' => 600], 'YT' => ['GST' => 500],
];
foreach ($expectedTaxes as $province => $expected) {
    // All values are synthetic pack data, no rates are shipped in production.
    $components = [];
    foreach ($expected as $type => $tax) {
        $components[] = component($type, $type === 'QST' ? 99750 : $tax * 100);
    }
    $context = context('CA', 'CA', 'B2B', province: $province);
    $rule = rule($context, 'DOMESTIC', $components);
    $decision = evaluate($context, [$rule]);
    check(array_column($decision['components'], 'amountMinor', 'type') === $expected, 'CA component totals '.$province);
    $context = context('CA', 'CA', 'B2B', province: $province, amount: 10000 + array_sum($expected), included: true);
    check(evaluate($context, [$rule])['netMinor'] === 10000, 'CA tax-included inverse '.$province);
}
$context = context('CA', 'CA', province: 'NS', date: '2025-03-31');
$old = rule($context, 'DOMESTIC', [component('HST', 150000)], from:'2024-01-01', until:'2025-04-01');
$new = rule($context, 'DOMESTIC', [component('HST', 140000)], from:'2025-04-01');
check(evaluate($context, [$old, $new])['taxMinor'] === 1500, 'Nova Scotia historical rate');
check(evaluate(context('CA', 'CA', province:'NS', date:'2025-04-01'), [$old, $new])['taxMinor'] === 1400, 'Nova Scotia effective boundary');

foreach ([299900, 300000, 300100] as $value) {
    $context = context('SK', 'NO', 'B2C', 'VOEC', ['highestItemIntrinsicNokMinor' => $value, 'lowValueGoodsEligible' => true,
        'voecCarrierConfirmed' => true, 'shipmentItemsEligible' => true]);
    $decision = evaluate($context, [rule($context, 'VOEC', [component('MVA', 250000)])]);
    check($decision['status'] === ($value < 300000 ? 'READY_FOR_RECONCILIATION' : 'REVIEW_REQUIRED'), 'VOEC item threshold');
}
$context = context('US', 'US');
check(evaluate($context, [])['status'] === 'UNSUPPORTED_JURISDICTION', 'Unknown destination blocked');
$context = context('CA', 'CA', province:'ON');
try {
    evaluate($context, [rule($context, 'DOMESTIC', [component('GST', 50000), component('HST', 130000)])]);
    throw new RuntimeException('Double tax must throw');
} catch (InvalidArgumentException $expected) {
    check(true, 'GST plus HST rule rejected');
}
$context = context('CA', 'CA', province:'BC');
$layered = rule($context, 'DOMESTIC', [component('GST', 50000), component('PST', 70000, 'NET_PLUS_PREVIOUS_TAX')]);
check(array_column(evaluate($context, [$layered])['components'], 'amountMinor') === [500, 735], 'Explicit compounded synthetic base');

check(MerchantProfile::validate([]) === MerchantProfile::empty(), 'Blank installation profile');
try {
    MerchantProfile::validate(['registrations' => [['id' => 'test', 'country' => 'CA', 'scheme' => 'GST_HST', 'from' => '2025-01-01']]]);
    throw new RuntimeException('Missing province must throw');
} catch (InvalidArgumentException $expected) {
    check(true, 'Missing province refused at onboarding');
}
check(MerchantVatRegistry::identify('SK', 'sk 000 000 0000')['number'] === 'SK0000000000', 'Normalizes a Slovak number');
check(MerchantVatRegistry::identify('GR', 'GR000000000')['issuer'] === 'EL', 'VIES uses EL for Greece');
check(MerchantVatRegistry::identify('GB', 'XI 000000000')['provider'] === 'vies'
    && MerchantVatRegistry::identify('GB', 'GB 000000000')['provider'] === 'manual', 'Only XI goes through VIES for the UK');
check(MerchantVatRegistry::identify('NO', 'NO 000 000 000 MVA')['local'] === '000000000', 'Norwegian MVA resolves organisation number');
check(MerchantVatRegistry::identify('CA', '000000000RT0001')['provider'] === 'manual', 'CRA lookup requires manual verification');
try {
    MerchantVatRegistry::identify('SK', 'DE000000000');
    throw new RuntimeException('Wrong issuer accepted');
} catch (InvalidArgumentException $expected) {
    check(true, 'Rejects wrong-country format');
}
$soap = '<env:Envelope xmlns:env="http://schemas.xmlsoap.org/soap/envelope/"><env:Body>'
    . '<checkVatResponse xmlns="urn:ec.europa.eu:taxud:vies:services:checkVat:types"><countryCode>SK</countryCode>'
    . '<vatNumber>0000000000</vatNumber><valid>true</valid></checkVatResponse></env:Body></env:Envelope>';
check(MerchantVatRegistry::viesStatus(200, $soap, 'SK', '0000000000') === 'confirmed'
    && MerchantVatRegistry::viesStatus(200, str_replace('true', 'false', $soap), 'SK', '0000000000') === 'not_confirmed',
    'Only explicit VIES validity decides the check');
check(MerchantVatRegistry::viesStatus(503, $soap, 'SK', '0000000000') === 'unavailable'
    && MerchantVatRegistry::viesStatus(200, '<empty/>', 'SK', '0000000000') === 'unavailable'
    && MerchantVatRegistry::viesStatus(200, $soap, 'SK', '0000000001') === 'unavailable',
    'Failed, unstructured or unrelated VIES responses cannot confirm a number');
check(MerchantVatRegistry::brregStatus(200, '{"organisasjonsnummer":"000000000","registrertIMvaregisteret":true}', '000000000') === 'confirmed'
    && MerchantVatRegistry::brregStatus(200, '{"organisasjonsnummer":"000000000","registrertIMvaregisteret":false}', '000000000') === 'not_confirmed'
    && MerchantVatRegistry::brregStatus(200, '{"organisasjonsnummer":"000000001","registrertIMvaregisteret":true}', '000000000') === 'unavailable',
    'Norwegian registry result must match the requested organisation and provide a boolean');
check(EuCheckout::buyerVat('CZ', 'CZ', 'Fixture Company', 'cz 00000001') === 'CZ00000001',
    'Czech business address and tax number normalize for verification');
check(EuCheckout::buyerVat('DE', 'DE', 'Fixture Company', 'DE000000001') === 'DE000000001'
    && EuCheckout::buyerVat('GR', 'GR', 'Fixture Company', 'EL000000001') === 'EL000000001',
    'Other EU destinations use the same rules including the Greek VIES prefix');
foreach ([['CZ', 'SK', 'Fixture Company', 'CZ00000001'], ['CZ', 'DE', 'Fixture Company', 'CZ00000001'],
    ['DE', 'DE', 'Fixture Company', 'CZ00000001'], ['SK', 'SK', 'Fixture Company', 'SK0000000001'],
    ['CZ', 'CZ', '', 'CZ00000001'], ['CZ', 'CZ', 'Fixture Company', ''],
    ['GB', 'GB', 'Fixture Company', 'XI000000001'], ['NO', 'NO', 'Fixture Company', 'NO000000001']] as $invalid) {
    check(EuCheckout::buyerVat(...[...$invalid, 'SK']) === null, 'Ineligible route or buyer data cannot use the EU checkout option');
}
$confirmedSteps = ['checkout-addresses-step' => ['step_is_complete' => true], 'checkout-delivery-step' => ['step_is_complete' => true]];
check(EuCheckout::shippingConfirmed($confirmedSteps) && !EuCheckout::shippingConfirmed([])
    && !EuCheckout::shippingConfirmed(['checkout-addresses-step' => ['step_is_complete' => true]]),
    'Checkout must have confirmed both the addresses and the delivery option');
$seller = array_replace(MerchantProfile::empty(), ['legalName' => 'Fixture Seller', 'seatCountry' => 'SK',
    'vatNumber' => 'SK0000000001', 'vatCheck' => ['status' => 'confirmed', 'checkedAt' => 1800000000],
    'warehouses' => [['id' => 'fixture-slovak-warehouse', 'country' => 'SK']]]);
check(EuCheckout::sellerEligible($seller, 1800000001) && !EuCheckout::sellerEligible($seller, 1800000000 + 30 * 86400)
    && !EuCheckout::sellerEligible($seller, 1799999999), 'Seller proof must come from a fresh, completed check');
check(!EuCheckout::sellerEligible(array_replace($seller, ['warehouses' => []]), 1800000001)
    && !EuCheckout::sellerEligible(array_replace($seller, ['warehouses' => [$seller['warehouses'][0], $seller['warehouses'][0]]]), 1800000001),
    'Checkout requires one dispatch warehouse to be designated by the merchant');
check(EuCheckout::buyerVat('SK', 'SK', 'Fixture Company', 'SK0000000001', 'CZ') === 'SK0000000001'
    && EuCheckout::buyerVat('FR', 'FR', 'Fixture Company', 'FR00000000001', 'FR') === null
    && EuCheckout::buyerVat('GB-NIR', 'GB-NIR', 'Fixture Company', 'XI000000001', 'FR') === 'XI000000001',
    'Domestic delivery depends on the dispatch territory and Slovakia can be an international destination');
$frWarehouse = ['id' => 'fixture-fr-warehouse', 'country' => 'FR', 'postcode' => '75001'];
$frSeller = MerchantProfile::validate(array_replace($seller, ['seatCountry' => 'FR', 'vatNumber' => 'FR00000000001',
    'warehouses' => [$frWarehouse]]));
check(EuCheckout::sellerEligible($frSeller, 1800000001), 'A French seller dispatching from France can use the checkout');
foreach (['CA' => '000000000RT0001', 'NO' => 'NO000000000', 'GB' => 'GB000000001'] as $seat => $number) {
    $foreignSeller = MerchantProfile::validate(array_replace($frSeller, ['seatCountry' => $seat, 'vatNumber' => $number,
        'vatCheck' => [], 'dispatchVatNumber' => 'FR00000000001', 'dispatchVatCheck' => $seller['vatCheck']]));
    check(EuCheckout::sellerEligible($foreignSeller, 1800000001), 'A seller in ' . $seat . ' can use a verified EU dispatch registration');
    check(EuCheckout::sellerIssue(array_replace($foreignSeller, ['dispatchVatCheck' => []]), 1800000001) === 'seller_unverified',
        'The foreign seller must verify the VAT number for the warehouse');
    check(EuCheckout::sellerIssue(array_replace($foreignSeller, ['dispatchVatNumber' => '', 'dispatchVatCheck' => []]), 1800000001) === 'seller_registration',
        'The home VAT number cannot qualify a foreign warehouse');
}
$niWarehouse = ['id' => 'fixture-ni-warehouse', 'country' => 'GB', 'region' => 'GB-NIR', 'postcode' => 'BT1 1AA'];
$niSeller = MerchantProfile::validate(array_replace($seller, ['seatCountry' => 'GB', 'vatNumber' => 'XI000000001',
    'warehouses' => [$niWarehouse]]));
check(EuCheckout::sellerEligible($niSeller, 1800000001), 'A verified XI number covers a Northern Ireland warehouse');
check(MerchantProfile::dispatchTerritory([array_replace($niWarehouse, ['region' => 'GB'])]) === null
    && MerchantProfile::dispatchTerritory([array_replace($niWarehouse, ['postcode' => 'SW1A 1AA'])]) === null,
    'Northern Ireland requires the warehouse region and a BT postcode');
check(EuVatTerritory::forAddress('GB', 'BT1 1AA') === 'GB-NIR'
    && EuVatTerritory::forAddress('XI', 'SW1A 1AA') === null
    && EuVatTerritory::forAddress('CY', 'CY-2008') === 'CY'
    && EuVatTerritory::forAddress('CY', '99010') === null,
    'Address checks distinguish Northern Ireland, Great Britain and the Cyprus Post postcode scheme');
foreach (['GB', 'CA', 'NO'] as $origin) {
    check(MerchantProfile::dispatchTerritory([['country' => $origin, 'postcode' => '10000']]) === null,
        'Direct dispatch from ' . $origin . ' is a separate export flow');
}
final class Address
{
    public function __construct(public int $id, public int $id_country, public int $id_state, public string $postcode)
    {
    }
}
$taxRoute = ['taxLocations' => [15 => [16, 0, '100 00'], 16 => [16, 0, '100 01']]];
check(EuCheckout::matchesTaxAddress(new Address(15, 16, 0, '100 00'), $taxRoute)
    && EuCheckout::matchesTaxAddress(new Address(0, 16, 0, '100 01'), $taxRoute),
    'Tax factory can receive an owned address or the same tax location as an unsaved core address');
check(!EuCheckout::matchesTaxAddress(new Address(47, 16, 0, '100 00'), $taxRoute)
    && !EuCheckout::matchesTaxAddress(new Address(0, 37, 0, '100 00'), $taxRoute)
    && !EuCheckout::matchesTaxAddress(new Address(15, 16, 0, '100 01'), $taxRoute),
    'Unrelated or stale tax addresses are rejected');
foreach (['AT', 'BE', 'BG', 'HR', 'CY', 'CZ', 'DK', 'EE', 'FI', 'FR', 'DE', 'GR', 'HU', 'IE', 'IT', 'LV',
    'LT', 'LU', 'MT', 'NL', 'PL', 'PT', 'RO', 'SI', 'ES', 'SE'] as $market) {
    $context = context('SK', $market, 'B2B', facts: [
        'buyerValidation' => 'VALID', 'buyerVatRegion' => $market, 'article138Evidence' => true,
    ]);
    check(evaluate($context, [rule($context, 'INTRA_COMMUNITY_EXEMPT', [], 'EXEMPT')])['kind'] === 'EXEMPT',
        'General preview can model ordinary B2B supply to ' . $market);
}
foreach ([['ES', '35001'], ['ES', '38001'], ['ES', '51001'], ['ES', '52001'], ['FI', '22100'], ['FR', '97100'],
    ['FR', '98800'], ['DE', '27498'], ['DE', '78266'], ['IT', '23041'], ['IT', '22061'], ['DK', '3900'],
    ['ES', ''], ['ES', '000'], ['GR', '630 86'], ['CY', '99010'], ['GB', 'BT1 1AA'], ['AX', '22100']] as [$country, $postcode]) {
    check(!EuVatTerritory::allowsIntraEuCheckout($country, $postcode), 'Checkout defers special or uncertain territories');
}
foreach ([['CZ', '110 00'], ['ES', '28001'], ['ES', '07001'], ['FI', '00100'], ['FR', '75001'], ['DE', '10115'],
    ['IT', '00118'], ['DK', '1050'], ['GR', '105 63']] as [$country, $postcode]) {
    check(EuVatTerritory::allowsIntraEuCheckout($country, $postcode), 'Checkout recognizes ordinary VAT territories');
}
foreach ([[999999, 1000000, true], [1000000, 1000000, true], [1000001, 0, false], [0, 1000001, false],
    [100000, null, false], [null, 100000, false]] as [$current, $previous, $allowed]) {
    $context = context('SK', 'CZ', mode: 'ORIGIN_THRESHOLD', facts: ['originThresholdEligible' => true,
        'currentEurTurnoverIncludingSaleMinor' => $current, 'previousEurTurnoverMinor' => $previous]);
    $decision = evaluate($context, [rule($context, 'ORIGIN_THRESHOLD', [component('VAT', 230000)])]);
    check(($decision['status'] === 'READY_FOR_RECONCILIATION') === $allowed, 'EU origin threshold checks both years and the sale that crosses the limit');
}
foreach ([[13500, 'B2C', true], [13501, 'B2C', false], [13500, 'B2B', false]] as [$value, $buyer, $allowed]) {
    $context = context('CA', 'GB-NIR', $buyer, 'IOSS', ['consignmentIntrinsicGbpMinor' => $value,
        'lowValueGoodsEligible' => true, 'importContextConfirmed' => true]);
    $decision = evaluate($context, [rule($context, 'NI_IOSS', [component('VAT', 200000)])]);
    check(($decision['status'] === 'READY_FOR_RECONCILIATION') === $allowed, 'Northern Ireland IOSS uses the consignment limit and consumer route');
}
foreach (['GB', 'IM'] as $origin) {
    $context = context($origin, 'GB-NIR', mode: 'IOSS', facts: ['consignmentIntrinsicGbpMinor' => 13500,
        'lowValueGoodsEligible' => true, 'importContextConfirmed' => true]);
    check(evaluate($context, [rule($context, 'NI_IOSS', [component('VAT', 200000)])])['status'] === 'REVIEW_REQUIRED',
        'Movements from Great Britain and the Isle of Man to Northern Ireland are excluded from IOSS');
}
$context = context('IM', 'GB');
check(evaluate($context, [rule($context, 'DOMESTIC', [component('VAT', 200000)])])['treatment'] === 'DOMESTIC',
    'Ordinary goods moving between the Isle of Man and Great Britain are treated within the same VAT area');
$context = context('SK', 'DE', facts: ['requiresTerritorialReview' => true]);
check(evaluate($context, [rule($context, 'ORDINARY_DISTANCE', [component('VAT', 190000)])])['reason'] === 'TAX_TERRITORY_REQUIRES_REVIEW',
    'An uncertain tax area cannot obtain a ready result from an otherwise matching rule');
$context = context('CA', 'CA', province: 'ON', facts: ['provincialExceptionConfirmed' => true]);
check(evaluate($context, [rule($context, 'DOMESTIC', [component('QST', 99750)])])['reason'] === 'INVALID_PROVINCIAL_TAX_COMPONENTS',
    'A provincial exception cannot add a tax component from another province');
$context = context('SK', 'NO', mode: 'VOEC', facts: ['highestItemIntrinsicNokMinor' => 999,
    'lowValueGoodsEligible' => true, 'voecCarrierConfirmed' => true, 'shipmentItemsEligible' => true]);
check(evaluate($context, [rule($context, 'VOEC', [component('VAT', 230000)])])['reason'] === 'INVALID_JURISDICTION_TAX_COMPONENTS',
    'Foreign tax components cannot be collected under Norwegian VOEC');
check(evaluate($context, [rule($context, 'VOEC', [], 'EXEMPT')])['reason'] === 'INCOMPATIBLE_TAX_TREATMENT',
    'The VOEC route does not accept a generic exempt quote');

$fixtures = json_decode(file_get_contents(__DIR__ . '/fixtures/tax-scenarios.json'), true, 24, JSON_THROW_ON_ERROR);
$expectedSampleTaxes = ['eu-origin-threshold' => 2300, 'gb-low-value-b2c' => 2000, 'ni-eligible-import-oss' => 2000,
    'ca-quebec-gst-qst' => 1498, 'no-voec-per-item' => 2500];
foreach ($fixtures['cases'] as $fixture) {
    $context = new TaxContext(...$fixture['context']);
    $pack = new RulePack('synthetic-check', $context->shopId, $context->entity, $fixture['approvalReference'], $fixture['rules']);
    $decision = (new TaxDecisionEngine())->evaluate($context, $pack);
    check(($decision['taxMinor'] ?? null) === $expectedSampleTaxes[$fixture['id']],
        'Public reproduction calculates the expected result for ' . $fixture['id']);
}

echo 'PASS: ' . $GLOBALS['checks'] . " isolated tax and profile assertions\n";
