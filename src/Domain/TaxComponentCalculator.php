<?php

namespace Joobox\VatManager\Domain;

final class TaxComponentCalculator
{
    public function calculate(array $rule, TaxContext $context): ?array
    {
        $net = $context->amountMinor;
        if ($context->taxIncluded && $rule['components']) {
            $lower = 0;
            $upper = $net;
            $net = null;
            while ($lower <= $upper) {
                $mid = intdiv($lower + $upper, 2);
                $gross = $mid + array_sum(array_column($this->components($rule, $context, $mid), 'amountMinor'));
                if ($gross === $context->amountMinor) {
                    $net = $mid;
                    break;
                }
                if ($gross < $context->amountMinor) {
                    $lower = $mid + 1;
                } else {
                    $upper = $mid - 1;
                }
            }
            if ($net === null) {
                // A pack needs its own approved rounding projection for this gross price.
                return null;
            }
        }
        $components = $this->components($rule, $context, $net);
        $tax = array_sum(array_column($components, 'amountMinor'));
        return [
            'netMinor' => $net,
            'taxMinor' => $tax,
            'totalMinor' => $net + $tax,
            'currency' => $context->currency,
            'components' => $components,
        ];
    }

    private function components(array $rule, TaxContext $context, int $net): array
    {
        $result = [];
        $priorTax = 0;
        foreach ($rule['components'] as $component) {
            $base = $component['base'] === 'NET_PLUS_PREVIOUS_TAX' ? $net + $priorTax : $net;
            $amount = intdiv($base * $component['ppm'] + 500_000, 1_000_000);
            $result[] = [
                'jurisdiction' => $context->destination === 'CA' ? 'CA-' . $context->province : $context->destination,
                'authority' => $component['authority'],
                'type' => $component['type'],
                'ruleId' => $rule['id'],
                'baseMinor' => $base,
                'ratePpm' => $component['ppm'],
                'amountMinor' => $amount,
                'currency' => $context->currency,
                'bucket' => $rule['bucket'],
                'rounding' => 'HALF_UP_PER_COMPONENT',
                'effectiveDate' => $rule['from'],
                'legalBasis' => $component['legalBasis'],
            ];
            $priorTax += $amount;
        }
        return $result;
    }
}
