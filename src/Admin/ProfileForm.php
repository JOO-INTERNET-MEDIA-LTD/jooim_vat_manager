<?php

namespace Joobox\VatManager\Admin;

use Configuration;
use Country;
use Currency;
use DateTimeZone;
use InvalidArgumentException;
use Joobox\VatManager\Domain\TaxContext;
use Joobox\VatManager\Infrastructure\MerchantProfile;
use Joobox\VatManager\Infrastructure\MerchantVatRegistry;

final class ProfileForm
{
    public const GROUPS = ['establishments', 'warehouses', 'registrations'];
    public const MAX_ROWS = 75;
    public const INVALID_DISPATCH_VAT = 'Invalid dispatch VAT number';

    public readonly array $countries;
    public readonly array $currencies;
    public readonly string $defaultCountry;
    public readonly string $defaultCurrency;
    public readonly string $timezone;

    public function __construct(int $shop, int $group, int $language)
    {
        $countryId = (int) Configuration::get('PS_SHOP_COUNTRY_ID', null, $group, $shop);
        $fallbackCountryId = (int) Configuration::get('PS_COUNTRY_DEFAULT', null, $group, $shop);
        $currencyId = (int) Configuration::get('PS_CURRENCY_DEFAULT', null, $group, $shop);

        $countries = [];
        $countryIds = [];
        foreach (Country::getCountries($language, false, false, false) as $row) {
            $code = $row['iso_code'] ?? '';
            if (preg_match('/\A[A-Z]{2}\z/D', $code)) {
                $countries[$code] = (string) (($row['name'] ?? '') ?: $code);
                $countryIds[(int) $row['id_country']] = $code;
            }
        }
        // The shop's own contact country can exist outside its shipping-country associations.
        foreach ([$countryId, $fallbackCountryId] as $id) {
            if ($id > 0 && !isset($countryIds[$id])) {
                $country = new Country($id, $language);
                if ((int) $country->id === $id && preg_match('/\A[A-Z]{2}\z/D', (string) $country->iso_code)) {
                    $countryIds[$id] = $country->iso_code;
                    $countries[$country->iso_code] = (string) ($country->name ?: $country->iso_code);
                }
            }
        }

        $currencies = [];
        $defaultCurrency = '';
        foreach (Currency::getCurrenciesByIdShop($shop) as $row) {
            $code = $row['iso_code'] ?? '';
            if (empty($row['deleted']) && preg_match('/\A[A-Z]{3}\z/D', $code)) {
                $name = $row['name'] ?? '';
                $currencies[$code] = $name !== '' && $name !== $code ? $name . ' (' . $code . ')' : $code;
                if ((int) $row['id_currency'] === $currencyId) {
                    $defaultCurrency = $code;
                }
            }
        }

        $this->countries = $countries;
        $this->currencies = $currencies;
        $this->defaultCountry = $countryIds[$countryId] ?? $countryIds[$fallbackCountryId] ?? '';
        $this->defaultCurrency = $defaultCurrency;
        $configuredTimezone = (string) Configuration::get('PS_TIMEZONE', null, $group, $shop);
        $this->timezone = in_array($configuredTimezone, DateTimeZone::listIdentifiers(), true)
            ? $configuredTimezone : 'UTC';
    }

    public function read(array $input, array $previous): array
    {
        if (($input['vat_form_end'] ?? null) !== '1') {
            throw new InvalidArgumentException('Incomplete form');
        }
        $seatCountry = self::choice($input, 'seatCountry', $this->countries, $previous['seatCountry']);
        $vatNumber = MerchantVatRegistry::identify(
            $seatCountry,
            self::text($input + ['vatNumber' => $previous['vatNumber']], 'vatNumber')
        )['number'];
        $profile = [
            'entity' => $previous['entity'] !== '' ? $previous['entity'] : 'entity-' . bin2hex(random_bytes(12)),
            'legalName' => self::text($input, 'legalName'),
            'seatCountry' => $seatCountry,
            'vatNumber' => $vatNumber,
            'vatCheck' => $seatCountry === $previous['seatCountry'] && $vatNumber === $previous['vatNumber']
                ? $previous['vatCheck'] : [],
            'reportingCurrency' => self::choice($input, 'reportingCurrency', $this->currencies, $previous['reportingCurrency']),
            'timezone' => $this->timezone,
        ];
        foreach (self::GROUPS as $group) {
            $profile[$group] = $this->readGroup($input[$group] ?? [], $previous[$group], $group);
        }
        $territory = MerchantProfile::dispatchTerritory($profile['warehouses']);
        $previousTerritory = MerchantProfile::dispatchTerritory($previous['warehouses']);
        $dispatchCountry = $territory === 'GB-NIR' ? 'XI' : ($territory ?? '');
        $dispatchVat = self::text($input + ['dispatchVatNumber' => $previous['dispatchVatNumber']], 'dispatchVatNumber');
        try {
            $profile['dispatchVatNumber'] = MerchantVatRegistry::identify($dispatchCountry, $dispatchVat)['number'];
        } catch (InvalidArgumentException $error) {
            throw new InvalidArgumentException(self::INVALID_DISPATCH_VAT, 0, $error);
        }
        $profile['dispatchVatCheck'] = $territory === $previousTerritory && $profile['dispatchVatNumber'] === $previous['dispatchVatNumber']
            ? $previous['dispatchVatCheck'] : [];
        return MerchantProfile::validate($profile);
    }

    private function readGroup(mixed $rows, array $previous, string $group): array
    {
        if (!is_array($rows) || count($rows) > self::MAX_ROWS) {
            throw new InvalidArgumentException('Invalid number of rows');
        }
        $byId = array_column($previous, null, 'id');
        $result = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                throw new InvalidArgumentException('Invalid row');
            }
            $id = self::text($row, 'id');
            $location = self::text($row, 'location');
            $values = $group === 'registrations'
                ? ['scheme' => self::text($row, 'scheme'), 'from' => self::text($row, 'from'), 'until' => self::text($row, 'until')]
                : ['name' => self::text($row, 'name')];
            if ($group === 'warehouses') {
                $values['postcode'] = strtoupper(self::text($row + ['postcode' => $byId[$id]['postcode'] ?? ''], 'postcode'));
            }
            if ($id === '' && $location === '' && !array_filter($values, static fn (string $value): bool => $value !== '')) {
                continue;
            }

            $old = $byId[$id] ?? null;
            if ($id !== '' && $old === null) {
                throw new InvalidArgumentException('Unknown row');
            }
            [$country, $region] = array_pad(explode(':', $location, 2), 2, '');
            $oldLocation = $old === null ? '' : self::locationKey($old);
            if ($location === '' || ($location !== $oldLocation && (!isset($this->countries[$country]) || !self::validRegion($country, $region)))) {
                throw new InvalidArgumentException('Invalid location');
            }

            $result[] = ['id' => $id !== '' ? $id : 'row-' . bin2hex(random_bytes(12)), 'country' => $country, 'region' => $region] + $values;
        }
        return $result;
    }

    public static function locationKey(array $record): string
    {
        return $record['country'] . ($record['region'] === '' ? '' : ':' . $record['region']);
    }

    private static function validRegion(string $country, string $region): bool
    {
        return match ($country) {
            'GB' => in_array($region, ['GB', 'GB-NIR'], true),
            'CA' => isset(TaxContext::CA_COMPONENTS[$region]),
            default => $region === '',
        };
    }

    private static function choice(array $input, string $key, array $choices, string $previous): string
    {
        $value = self::text($input, $key);
        if ($value !== '' && $value !== $previous && !isset($choices[$value])) {
            throw new InvalidArgumentException('Unknown choice');
        }
        return $value;
    }

    private static function text(array $input, string $key): string
    {
        $value = $input[$key] ?? null;
        if (!is_string($value) || strlen($value) > 256) {
            throw new InvalidArgumentException('Invalid field');
        }
        return trim($value);
    }
}
