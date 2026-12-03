<?php

namespace Joobox\VatManager\Domain;

interface JurisdictionPolicy
{
    /** Return a route-specific treatment, or null when evidence is insufficient. */
    public function treatment(TaxContext $context): ?string;
}

final class EuropeanGoodsPolicy implements JurisdictionPolicy
{
    public function treatment(TaxContext $context): ?string
    {
        $origin = $context->origin;
        $destination = $context->destination;

        if ($origin === $destination) {
            if ($context->mode === 'SME') {
                return $context->approved('smeEligible') ? 'SME_EXEMPT' : null;
            }
            return $context->mode === 'ORDINARY' ? 'DOMESTIC' : null;
        }
        if (!TaxContext::isEuGoodsArea($origin)) {
            if ($context->mode === 'IOSS') {
                $value = $context->integer('consignmentIntrinsicEurMinor');
                return $context->buyerType === 'B2C' && $value !== null && $value <= 15_000
                    && $context->approved('lowValueGoodsEligible') && $context->approved('importContextConfirmed')
                    ? 'IOSS' : null;
            }
            return $context->mode === 'ORDINARY' && $context->approved('importContextConfirmed') ? 'IMPORT' : null;
        }
        if ($context->mode === 'SME') {
            return $context->approved('smeEligible') ? 'SME_EXEMPT' : null;
        }
        if ($context->buyerType === 'B2B') {
            $idRegion = $context->facts['buyerVatRegion'] ?? null;
            if ($context->mode === 'ORDINARY' && ($context->facts['buyerValidation'] ?? null) === 'VALID'
                && is_string($idRegion) && TaxContext::isEuGoodsArea($idRegion) && $idRegion !== $origin
                && $context->approved('article138Evidence')) {
                return 'INTRA_COMMUNITY_EXEMPT';
            }
            return $context->mode === 'ORDINARY' && $context->approved('independentTaxDetermination') ? 'STANDARD_B2B_REVIEWED' : null;
        }
        if ($context->mode === 'ORIGIN_THRESHOLD') {
            $thisYear = $context->integer('currentEurTurnoverIncludingSaleMinor');
            $previousYear = $context->integer('previousEurTurnoverMinor');
            return $context->approved('originThresholdEligible') && $thisYear !== null && $previousYear !== null
                && $thisYear <= 1_000_000 && $previousYear <= 1_000_000 ? 'ORIGIN_THRESHOLD' : null;
        }
        return in_array($context->mode, ['ORDINARY', 'OSS_UNION'], true) ? $context->mode . '_DISTANCE' : null;
    }
}

final class GreatBritainPolicy implements JurisdictionPolicy
{
    public function treatment(TaxContext $context): ?string
    {
        if ($context->mode !== 'ORDINARY') {
            return null;
        }
        if (in_array($context->origin, ['GB', 'IM'], true)) {
            return 'DOMESTIC';
        }
        if ($context->origin === 'GB-NIR') {
            return $context->approved('ukInternalMovementConfirmed') ? 'UK_INTERNAL' : null;
        }
        if ($context->destination === 'IM') {
            return null;
        }
        $value = $context->integer('consignmentIntrinsicGbpMinor');
        if ($value === null || !$context->approved('importContextConfirmed')) {
            return null;
        }
        if ($value > 13_500) {
            return 'IMPORT';
        }
        if (!$context->approved('lowValueGoodsEligible')) {
            return null;
        }
        if ($context->buyerType === 'B2C') {
            return 'LOW_VALUE_SUPPLY';
        }
        return ($context->facts['buyerValidation'] ?? null) === 'VALID' && ($context->facts['buyerVatRegion'] ?? null) === 'GB'
            ? 'LOW_VALUE_REVERSE_CHARGE'
            : ($context->approved('independentTaxDetermination') ? 'LOW_VALUE_SUPPLY' : null);
    }
}

final class NorthernIrelandPolicy implements JurisdictionPolicy
{
    public function treatment(TaxContext $context): ?string
    {
        if (in_array($context->origin, ['GB', 'IM'], true)) {
            return $context->mode === 'ORDINARY' && $context->approved('ukInternalMovementConfirmed') ? 'UK_INTERNAL' : null;
        }
        if (TaxContext::isEuGoodsArea($context->origin)) {
            return (new EuropeanGoodsPolicy())->treatment($context);
        }
        $value = $context->integer('consignmentIntrinsicGbpMinor');
        if ($value === null || !$context->approved('importContextConfirmed')) {
            return null;
        }
        $lowValueConsumerSupply = $value <= 13_500 && $context->buyerType === 'B2C' && $context->approved('lowValueGoodsEligible');
        if ($context->mode === 'IOSS') {
            return $lowValueConsumerSupply ? 'NI_IOSS' : null;
        }
        if ($context->mode !== 'ORDINARY') {
            return null;
        }
        if ($lowValueConsumerSupply) {
            return 'NI_LOW_VALUE_IMPORT_SUPPLY';
        }
        return 'IMPORT';
    }
}

final class CanadaPolicy implements JurisdictionPolicy
{
    public function treatment(TaxContext $context): ?string
    {
        if ($context->mode !== 'ORDINARY' || !isset(TaxContext::CA_COMPONENTS[$context->province])) {
            return null;
        }
        if ($context->origin === 'CA') {
            return 'DOMESTIC';
        }
        return $context->approved('importContextConfirmed') ? 'IMPORT' : null;
    }
}

final class NorwayPolicy implements JurisdictionPolicy
{
    public function treatment(TaxContext $context): ?string
    {
        if ($context->mode === 'ORDINARY') {
            return $context->origin === 'NO' ? 'DOMESTIC' : ($context->approved('importContextConfirmed') ? 'IMPORT' : null);
        }
        if ($context->mode !== 'VOEC' || $context->buyerType !== 'B2C' || $context->origin === 'NO'
            || !$context->approved('lowValueGoodsEligible') || !$context->approved('voecCarrierConfirmed')
            || !$context->approved('shipmentItemsEligible')) {
            return null;
        }
        $value = $context->integer('highestItemIntrinsicNokMinor');
        return $value !== null && $value < 300_000 ? 'VOEC' : null;
    }
}
