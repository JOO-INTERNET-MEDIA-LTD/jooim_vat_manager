<?php

namespace Joobox\VatManager\Domain;

use DateTimeImmutable;
use InvalidArgumentException;

final class TaxContext
{
    private const EU_STATES = [
        'AT', 'BE', 'BG', 'HR', 'CY', 'CZ', 'DK', 'EE', 'FI', 'FR', 'DE', 'GR', 'HU', 'IE',
        'IT', 'LV', 'LT', 'LU', 'MT', 'NL', 'PL', 'PT', 'RO', 'SK', 'SI', 'ES', 'SE',
    ];

    public const CA_COMPONENTS = [
        'AB' => ['GST'], 'BC' => ['GST', 'PST'], 'MB' => ['GST', 'RST'],
        'NB' => ['HST'], 'NL' => ['HST'], 'NS' => ['HST'], 'NT' => ['GST'],
        'NU' => ['GST'], 'ON' => ['HST'], 'PE' => ['HST'], 'QC' => ['GST', 'QST'],
        'SK' => ['GST', 'PST'], 'YT' => ['GST'],
    ];

    public function __construct(
        public readonly int $shopId,
        public readonly string $entity,
        public readonly string $origin,
        public readonly string $destination,
        public readonly string $province,
        public readonly string $date,
        public readonly string $category,
        public readonly string $currency,
        public readonly int $amountMinor,
        public readonly bool $taxIncluded,
        public readonly string $buyerType,
        public readonly string $mode,
        public readonly array $facts = []
    ) {
        $dateObject = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if ($shopId < 1 || !self::identifier($entity) || !self::identifier($category)
            || !$dateObject || $dateObject->format('Y-m-d') !== $date
            || !preg_match('/\A[A-Z]{3}\z/D', $currency) || $amountMinor < 0 || $amountMinor > 1_000_000_000
            || !in_array($buyerType, ['B2C', 'B2B'], true)
            || !preg_match('/\A(?:[A-Z]{2}|GB-NIR)\z/D', $origin)
            || !preg_match('/\A(?:[A-Z]{2}|GB-NIR)\z/D', $destination)) {
            throw new InvalidArgumentException('Malformed tax context');
        }
    }

    public static function identifier(string $value): bool
    {
        return preg_match('/\A[a-zA-Z0-9][a-zA-Z0-9_.-]{0,63}\z/D', $value) === 1;
    }

    public static function isEu(string $region): bool
    {
        return in_array($region, self::EU_STATES, true);
    }

    public static function isEuGoodsArea(string $region): bool
    {
        return self::isEu($region) || $region === 'GB-NIR';
    }

    public function approved(string $fact): bool
    {
        return ($this->facts[$fact] ?? null) === true;
    }

    public function integer(string $fact): ?int
    {
        $value = $this->facts[$fact] ?? null;
        return is_int($value) && $value >= 0 ? $value : null;
    }
}
