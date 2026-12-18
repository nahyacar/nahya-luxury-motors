<?php

namespace App\Services;

class TaxCalculator
{
    public function rate(): float
    {
        return showroom_vat_rate();
    }

    /**
     * Split a gross (VAT-inclusive) amount according to the VAT track.
     *
     * - standard: VAT is extracted from the full price.
     * - margin:   VAT is extracted from the gross profit only (used cars bought
     *             from private individuals, section 5(a) of the VAT law).
     * - exempt / none: no VAT at all.
     *
     * @return array{track: string, rate: float, gross: float, net: float, vat: float, margin_purchase: ?float, margin_gross: ?float, margin_net: ?float, margin_vat: ?float}
     */
    public function calculate(float $gross, string $track = 'standard', ?float $purchasePrice = null, ?float $rate = null): array
    {
        $gross = round(max(0, $gross), 2);
        $rate = $rate ?? $this->rate();

        if (! in_array($track, ['standard', 'margin', 'exempt', 'none'], true)) {
            $track = 'standard';
        }

        if ($track === 'standard') {
            $net = round($gross / (1 + $rate / 100), 2);

            return [
                'track' => 'standard',
                'rate' => $rate,
                'gross' => $gross,
                'net' => $net,
                'vat' => round($gross - $net, 2),
                'margin_purchase' => null,
                'margin_gross' => null,
                'margin_net' => null,
                'margin_vat' => null,
            ];
        }

        if ($track === 'margin') {
            $purchase = round(max(0, (float) ($purchasePrice ?? 0)), 2);
            $margin = round(max(0, $gross - $purchase), 2);
            $net = round($margin / (1 + $rate / 100), 2);
            $vat = round($margin - $net, 2);

            return [
                'track' => 'margin',
                'rate' => $rate,
                'gross' => $gross,
                'net' => $net,
                'vat' => $vat,
                'margin_purchase' => $purchase,
                'margin_gross' => $margin,
                'margin_net' => $net,
                'margin_vat' => $vat,
            ];
        }

        return [
            'track' => $track,
            'rate' => 0.0,
            'gross' => $gross,
            'net' => $gross,
            'vat' => 0.0,
            'margin_purchase' => null,
            'margin_gross' => null,
            'margin_net' => null,
            'margin_vat' => null,
        ];
    }
}
