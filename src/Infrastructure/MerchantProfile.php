<?php

namespace Joobox\VatManager\Infrastructure;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use Joobox\VatManager\Domain\EuVatTerritory;
use Joobox\VatManager\Domain\TaxContext;

/** Draft profile. Approval and real credentials live in separate workflows. */
final class MerchantProfile
{
    public static function empty(): array
    {
        return [
            'entity' => '', 'legalName' => '', 'seatCountry' => '', 'reportingCurrency' => '', 'timezone' => '',
            'vatNumber' => '', 'vatCheck' => [], 'dispatchVatNumber' => '', 'dispatchVatCheck' => [],
            'establishments' => [], 'warehouses' => [], 'registrations' => [],
        ];
    }

    public static function validate(array $profile): array
    {
        $profile = self::keys($profile, self::empty());
        self::optional($profile['entity'], static fn ($value) => TaxContext::identifier($value));
        self::optional($profile['legalName'], [self::class, 'name']);
        self::optional($profile['seatCountry'], [self::class, 'country']);
        self::optional($profile['reportingCurrency'], static fn ($value) => preg_match('/\A[A-Z]{3}\z/D', $value) === 1);
        self::optional($profile['timezone'], static fn ($value) => in_array($value, DateTimeZone::listIdentifiers(), true));
        self::optional($profile['vatNumber'], static function (string $number) use ($profile): bool {
            return MerchantVatRegistry::identify($profile['seatCountry'], $number)['number'] === $number;
        });
        self::validateCheck($profile['vatCheck'], $profile['seatCountry'], $profile['vatNumber']);
        foreach (['establishments', 'warehouses'] as $group) {
            $profile[$group] = self::items($profile[$group], static function (array $item) use ($group): array {
                $fields = ['id' => '', 'country' => '', 'region' => '', 'name' => ''];
                if ($group === 'warehouses') {
                    $fields['postcode'] = '';
                }
                $item = self::keys($item, $fields);
                self::location($item);
                self::optional($item['name'], [self::class, 'name']);
                if ($group === 'warehouses') {
                    self::optional($item['postcode'], static fn ($value) => preg_match('/\A[A-Z0-9][A-Z0-9 -]{0,15}\z/Di', $value) === 1);
                }
                return $item;
            });
        }
        $dispatch = self::dispatchTerritory($profile['warehouses']);
        $dispatchIssuer = $dispatch === 'GB-NIR' ? 'XI' : ($dispatch ?? '');
        self::optional($profile['dispatchVatNumber'], static fn ($number) => $dispatch !== null
            && MerchantVatRegistry::identify($dispatchIssuer, $number)['number'] === $number);
        self::validateCheck($profile['dispatchVatCheck'], $dispatchIssuer, $profile['dispatchVatNumber']);
        $profile['registrations'] = self::items($profile['registrations'], static function (array $item): array {
            $item = self::keys($item, ['id' => '', 'country' => '', 'region' => '', 'scheme' => '', 'from' => '', 'until' => '']);
            self::location($item);
            if (!in_array($item['scheme'], ['VAT', 'OSS_UNION', 'IOSS', 'SME_EX', 'UK_VAT', 'XI', 'GST_HST',
                'QST_GENERAL', 'QST_SPECIFIED', 'PST', 'RST', 'MVA', 'VOEC'], true)) {
                throw new InvalidArgumentException('Invalid scheme');
            }
            if (!self::date($item['from']) || ($item['until'] !== ''
                && (!self::date($item['until']) || $item['until'] <= $item['from']))) {
                throw new InvalidArgumentException('Invalid registration dates');
            }
            return $item;
        });
        return $profile;
    }

    public static function dispatchTerritory(array $warehouses): ?string
    {
        if (count($warehouses) !== 1) {
            return null;
        }
        $warehouse = $warehouses[0];
        $territory = EuVatTerritory::forAddress($warehouse['country'], $warehouse['postcode'] ?? '');
        return $territory === 'GB-NIR' && ($warehouse['region'] ?? '') !== 'GB-NIR' ? null : $territory;
    }

    private static function validateCheck(mixed $check, string $country, string $number): void
    {
        if ($check !== [] && (!is_array($check) || count($check) !== 2
            || !in_array($check['status'] ?? null, MerchantVatRegistry::STATUSES, true)
            || !is_int($check['checkedAt'] ?? null) || $check['checkedAt'] < 1
            || !in_array(MerchantVatRegistry::identify($country, $number)['provider'], ['vies', 'brreg'], true))) {
            throw new InvalidArgumentException('Invalid VAT check');
        }
    }

    private static function keys(array $input, array $defaults): array
    {
        if (array_diff_key($input, $defaults)) {
            throw new InvalidArgumentException('Unexpected profile field');
        }
        return array_replace($defaults, $input);
    }

    private static function optional($value, callable $validate): void
    {
        if (!is_string($value) || ($value !== '' && !$validate($value))) {
            throw new InvalidArgumentException('Invalid profile field');
        }
    }

    private static function items($items, callable $validate): array
    {
        if (!is_array($items) || !array_is_list($items) || count($items) > 75) {
            throw new InvalidArgumentException('Invalid profile list');
        }
        $seen = [];
        $result = [];
        foreach ($items as $item) {
            if (!is_array($item)) {
                throw new InvalidArgumentException('Invalid profile item');
            }
            $record = $validate($item);
            if (isset($seen[$record['id']])) {
                throw new InvalidArgumentException('Duplicate profile item');
            }
            $seen[$record['id']] = true;
            $result[] = $record;
        }
        return $result;
    }

    private static function location(array $record): void
    {
        if (!is_string($record['id']) || !TaxContext::identifier($record['id']) || !self::country($record['country'])
            || !is_string($record['region']) || ($record['region'] !== '' && !TaxContext::identifier($record['region']))) {
            throw new InvalidArgumentException('Invalid profile location');
        }
        if ($record['country'] === 'CA' && !isset(TaxContext::CA_COMPONENTS[$record['region']])) {
            throw new InvalidArgumentException('Canadian reporting province required');
        }
        if ($record['country'] === 'GB' && !in_array($record['region'], ['GB', 'GB-NIR'], true)) {
            throw new InvalidArgumentException('UK goods region required');
        }
    }

    private static function name(string $value): bool
    {
        return strlen($value) <= 190 && preg_match('/\A[^\p{C}<>]+\z/uD', $value) === 1;
    }

    private static function country($value): bool
    {
        return is_string($value) && preg_match('/\A[A-Z]{2}\z/D', $value) === 1;
    }

    private static function date($value): bool
    {
        if (!is_string($value)) {
            return false;
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return $date !== false && $date->format('Y-m-d') === $value;
    }
}
