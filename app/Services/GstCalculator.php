<?php

namespace App\Services;

use App\Models\CompanySetting;

class GstCalculator
{
    public static function calculate(
        float $taxableAmount,
        string $clientState,
        bool $applyGst,
        ?float $gstRate = null
    ): array {
        $rate = $gstRate ?? (float) CompanySetting::current()->default_gst_rate;
        $isLocal = $clientState !== 'Foreign';
        $taxType = 'NONE';
        $cgst = 0.0;
        $sgst = 0.0;
        $igst = 0.0;

        if ($isLocal && $applyGst) {
            if ($clientState === 'Punjab') {
                $taxType = 'CGST_SGST';
                $halfRate = $rate / 2;
                $cgst = round($taxableAmount * ($halfRate / 100), 2);
                $sgst = round($taxableAmount * ($halfRate / 100), 2);
            } else {
                $taxType = 'IGST';
                $igst = round($taxableAmount * ($rate / 100), 2);
            }
        }

        $totalTax = round($cgst + $sgst + $igst, 2);

        return [
            'taxable_amount' => round($taxableAmount, 2),
            'tax_type' => $taxType,
            'cgst' => $cgst,
            'sgst' => $sgst,
            'igst' => $igst,
            'total_tax' => $totalTax,
            'grand_total' => round($taxableAmount + $totalTax, 2),
            'gst_rate' => $rate,
            'cgst_rate' => $taxType === 'CGST_SGST' ? $rate / 2 : 0,
            'sgst_rate' => $taxType === 'CGST_SGST' ? $rate / 2 : 0,
            'igst_rate' => $taxType === 'IGST' ? $rate : 0,
        ];
    }

    public static function forInvoice(object $invoice): array
    {
        if ($invoice->taxable_amount !== null && $invoice->grand_total !== null) {
            return [
                'taxable_amount' => (float) $invoice->taxable_amount,
                'tax_type' => $invoice->tax_type,
                'cgst' => (float) $invoice->cgst_amount,
                'sgst' => (float) $invoice->sgst_amount,
                'igst' => (float) $invoice->igst_amount,
                'total_tax' => (float) $invoice->cgst_amount + (float) $invoice->sgst_amount + (float) $invoice->igst_amount,
                'grand_total' => (float) $invoice->grand_total,
            ];
        }

        $taxable = (float) $invoice->usd_amount;

        return static::calculate(
            $taxable,
            $invoice->client_state,
            (bool) $invoice->apply_gst
        );
    }
}
