<?php

namespace Joobox\VatManager\Domain;

use DateTimeImmutable;
use InvalidArgumentException;

/** A versioned, shop-bound ruleset supplied by a trusted server-side repository. */
final class RulePack
{
    private const TAX_TYPES = ['VAT', 'GST', 'HST', 'PST', 'RST', 'QST', 'MVA'];

    public function __construct(
        public readonly string $revision,
        private readonly int $shopId,
        private readonly string $entity,
        private readonly ?string $approvalReference,
        private readonly array $rules
    ) {
        if (!TaxContext::identifier($revision) || $shopId < 1 || !TaxContext::identifier($entity)
            || ($approvalReference !== null && !TaxContext::identifier($approvalReference))) {
            throw new InvalidArgumentException('Malformed rule pack identity');
        }
        foreach ($rules as $rule) {
            self::validate($rule);
        }
    }

    public function rule(TaxContext $context, string $treatment): ?array
    {
        if ($this->approvalReference === null || $context->shopId !== $this->shopId || $context->entity !== $this->entity) {
            return null;
        }
        $matches = array_filter($this->rules, static function (array $rule) use ($context, $treatment): bool {
            return $rule['destination'] === $context->destination
                && $rule['origin'] === $context->origin
                && $rule['province'] === $context->province
                && $rule['category'] === $context->category
                && $rule['currency'] === $context->currency
                && $rule['buyerType'] === $context->buyerType
                && $rule['treatment'] === $treatment
                && $rule['from'] <= $context->date
                && ($rule['until'] === null || $context->date < $rule['until']);
        });
        return count($matches) === 1 ? reset($matches) : null;
    }

    private static function validate(array $rule): void
    {
        foreach (['id', 'origin', 'destination', 'category', 'currency', 'buyerType', 'treatment', 'bucket'] as $name) {
            if (!is_string($rule[$name] ?? null) || !TaxContext::identifier($rule[$name])) {
                throw new InvalidArgumentException('Incomplete rule');
            }
        }
        if (!isset($rule['province']) || !is_string($rule['province']) || !array_key_exists('registrationScheme', $rule)
            || !self::date($rule['from'] ?? null) || !array_key_exists('until', $rule)
            || ($rule['until'] !== null && (!self::date($rule['until']) || $rule['until'] <= $rule['from']))
            || !self::source($rule['legalBasis'] ?? null)
            || !is_string($rule['invoiceDisclosure'] ?? null) || strlen($rule['invoiceDisclosure']) > 1024
            || ($rule['registrationScheme'] !== null && (!is_string($rule['registrationScheme']) || !TaxContext::identifier($rule['registrationScheme'])))
            || !in_array($rule['kind'] ?? null, ['TAXED', 'ZERO_RATED', 'EXEMPT', 'REVERSE_CHARGE', 'BORDER_TAX'], true)
            || !is_array($rule['components'] ?? null) || count($rule['components']) > 4
            || (in_array($rule['kind'], ['TAXED', 'ZERO_RATED'], true) && !$rule['components'])
            || (in_array($rule['kind'], ['EXEMPT', 'REVERSE_CHARGE', 'BORDER_TAX'], true) && $rule['components'])) {
            throw new InvalidArgumentException('Malformed tax rule');
        }
        $types = [];
        foreach ($rule['components'] as $component) {
            if (!in_array($component['type'] ?? null, self::TAX_TYPES, true)
                || !is_string($component['authority'] ?? null) || !TaxContext::identifier($component['authority'])
                || !self::source($component['legalBasis'] ?? null)
                || !is_int($component['ppm'] ?? null) || $component['ppm'] < 0 || $component['ppm'] > 1_000_000
                || ($rule['kind'] === 'ZERO_RATED' && $component['ppm'] !== 0)
                || !in_array($component['base'] ?? null, ['NET', 'NET_PLUS_PREVIOUS_TAX'], true)
                || in_array($component['type'], $types, true)) {
                throw new InvalidArgumentException('Malformed tax component');
            }
            $types[] = $component['type'];
        }
        if ($rule['kind'] === 'TAXED' && max(array_column($rule['components'], 'ppm')) === 0) {
            throw new InvalidArgumentException('A taxable rule needs a positive rate');
        }
        if (in_array('GST', $types, true) && in_array('HST', $types, true)) {
            throw new InvalidArgumentException('GST and HST cannot be combined');
        }
    }

    private static function date($value): bool
    {
        if (!is_string($value)) {
            return false;
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return $date !== false && $date->format('Y-m-d') === $value;
    }

    private static function source($value): bool
    {
        return is_string($value) && strlen($value) <= 512 && filter_var($value, FILTER_VALIDATE_URL) !== false
            && parse_url($value, PHP_URL_SCHEME) === 'https';
    }
}
