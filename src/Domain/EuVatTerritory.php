<?php

namespace Joobox\VatManager\Domain;

final class EuVatTerritory
{
    public static function forAddress(string $country, string $postcode): ?string
    {
        $normalized = strtoupper(preg_replace('/[\s-]+/u', '', trim($postcode)) ?? '');
        if (in_array($country, ['GB', 'XI'], true)) {
            return preg_match('/\ABT[0-9]{1,2}[0-9][A-Z]{2}\z/D', $normalized) === 1 ? 'GB-NIR' : null;
        }
        return self::allowsIntraEuCheckout($country, $postcode) ? $country : null;
    }

    /** Format and territorial checks complement the merchant's verified dispatch conditions. */
    public static function allowsIntraEuCheckout(string $country, string $postcode): bool
    {
        if (!TaxContext::isEu($country)) {
            return false;
        }
        $postcode = preg_replace('/[\s-]+/u', '', trim($postcode)) ?? '';
        return match ($country) {
            'ES' => self::numeric($postcode, 5) && !in_array(substr($postcode, 0, 2), ['35', '38', '51', '52'], true),
            'FI' => self::numeric($postcode, 5) && !str_starts_with($postcode, '22'),
            'FR' => self::numeric($postcode, 5) && !in_array(substr($postcode, 0, 2), ['00', '97', '98', '99'], true),
            'DE' => self::numeric($postcode, 5) && !in_array($postcode, ['27498', '78266'], true),
            'IT' => self::numeric($postcode, 5) && !in_array($postcode, ['22061', '23041'], true),
            'DK' => self::numeric($postcode, 4) && !str_starts_with($postcode, '39'),
            'GR' => self::numeric($postcode, 5) && $postcode !== '63086',
            // Cyprus Post uses four digits for its domestic network, with an optional CY prefix.
            'CY' => preg_match('/\A(?:CY)?[1-9][0-9]{3}\z/D', strtoupper($postcode)) === 1,
            default => true,
        };
    }

    private static function numeric(string $postcode, int $length): bool
    {
        return strlen($postcode) === $length && ctype_digit($postcode);
    }
}
