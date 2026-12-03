<?php

namespace Joobox\VatManager\Domain;

final class TaxDecisionEngine
{
    public function evaluate(TaxContext $context, RulePack $pack): array
    {
        $policy = match ($context->destination) {
            'GB', 'IM' => new GreatBritainPolicy(),
            'GB-NIR' => new NorthernIrelandPolicy(),
            'CA' => new CanadaPolicy(),
            'NO' => new NorwayPolicy(),
            default => TaxContext::isEu($context->destination) ? new EuropeanGoodsPolicy() : null,
        };
        if ($policy === null) {
            return ['status' => 'UNSUPPORTED_JURISDICTION'];
        }
        if ($context->approved('requiresTerritorialReview')) {
            return $this->review('TAX_TERRITORY_REQUIRES_REVIEW');
        }
        $treatment = $policy->treatment($context);
        if ($treatment === null) {
            return $this->review('MISSING_OR_INELIGIBLE_TRANSACTION_FACTS');
        }
        $rule = $pack->rule($context, $treatment);
        if ($rule === null) {
            return $this->review('UNAPPROVED_MISSING_OR_AMBIGUOUS_RULE') + ['treatment' => $treatment];
        }
        $scheme = $rule['registrationScheme'];
        $registrations = $context->facts['sellerRegistrationRefs'] ?? [];
        $registration = is_array($registrations) && $scheme !== null ? ($registrations[$scheme] ?? null) : null;
        if ($scheme !== null && (!is_string($registration) || !TaxContext::identifier($registration))) {
            return $this->review('MISSING_SELLER_REGISTRATION_EVIDENCE');
        }
        if ($scheme === null && !$context->approved('sellerRegistrationNotRequired')) {
            return $this->review('MISSING_SELLER_REGISTRATION_BASIS');
        }
        $expectedKind = match ($treatment) {
            'INTRA_COMMUNITY_EXEMPT', 'SME_EXEMPT' => 'EXEMPT',
            'LOW_VALUE_REVERSE_CHARGE' => 'REVERSE_CHARGE',
            default => null,
        };
        if (($expectedKind !== null && $rule['kind'] !== $expectedKind)
            || ($expectedKind === null && $rule['kind'] === 'REVERSE_CHARGE')) {
            return $this->review('INCOMPATIBLE_TAX_TREATMENT');
        }
        $types = array_column($rule['components'], 'type');
        $allowedTypes = match ($context->destination) {
            'CA' => ['GST', 'HST', 'PST', 'QST', 'RST'],
            'NO' => ['MVA'],
            default => ['VAT'],
        };
        if (array_diff($types, $allowedTypes)) {
            return $this->review('INVALID_JURISDICTION_TAX_COMPONENTS');
        }
        if (in_array($treatment, ['IOSS', 'NI_IOSS', 'OSS_UNION_DISTANCE', 'VOEC', 'LOW_VALUE_SUPPLY', 'NI_LOW_VALUE_IMPORT_SUPPLY'], true)
            && !in_array($rule['kind'], ['TAXED', 'ZERO_RATED'], true)) {
            return $this->review('INCOMPATIBLE_TAX_TREATMENT');
        }
        if ($context->destination === 'CA' && $treatment === 'DOMESTIC' && in_array($rule['kind'], ['TAXED', 'ZERO_RATED'], true)) {
            $expected = TaxContext::CA_COMPONENTS[$context->province];
            if (array_diff($types, $expected) || (array_diff($expected, $types) && !$context->approved('provincialExceptionConfirmed'))) {
                return $this->review('INVALID_PROVINCIAL_TAX_COMPONENTS');
            }
        }
        if ($rule['kind'] === 'BORDER_TAX' && ($treatment !== 'IMPORT' || !$context->approved('borderTaxDisclosureConfirmed'))) {
            return $this->review('BORDER_TAX_DISCLOSURE_REQUIRED');
        }
        $result = (new TaxComponentCalculator())->calculate($rule, $context);
        if ($result === null) {
            return $this->review('TAX_INCLUDED_ROUNDING_REQUIRES_REVIEW');
        }
        return $result + [
            'status' => 'READY_FOR_RECONCILIATION',
            'treatment' => $treatment,
            'kind' => $rule['kind'],
            'ruleId' => $rule['id'],
            'revision' => $pack->revision,
            'registrationRef' => $registration,
            'invoiceDisclosure' => $rule['invoiceDisclosure'],
            'bucket' => $rule['bucket'],
            'legalBasis' => $rule['legalBasis'],
            'checkoutCollectedTaxMinor' => $result['taxMinor'],
            'borderTax' => $rule['kind'] === 'BORDER_TAX' ? 'COLLECTED_AT_BORDER' : 'NOT_ASSESSED',
        ];
    }

    private function review(string $reason): array
    {
        return ['status' => 'REVIEW_REQUIRED', 'reason' => $reason];
    }
}
