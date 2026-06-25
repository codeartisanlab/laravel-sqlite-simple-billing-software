<?php

namespace App\Support;

use App\Enums\InvoiceStatus;
use App\Models\CompanySetting;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Services\GstCalculator;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class InvoicePreviewFactory
{
    public static function sampleForCompany(CompanySetting $company): Invoice
    {
        $invoice = new Invoice([
            'invoice_no' => $company->invoice_prefix.'PREVIEW',
            'invoice_date' => now()->toDateString(),
            'invoice_type' => 'tax_invoice',
            'status' => InvoiceStatus::Draft,
            'client_name' => 'Sample Client Ltd.',
            'client_address' => '123 Business Park, Riyadh, Saudi Arabia',
            'client_contact_number' => '+966 50 000 0000',
            'client_state' => 'Foreign',
            'client_gstin' => null,
            'is_local' => false,
            'apply_gst' => false,
            'tax_type' => 'NONE',
            'purpose_code' => 'Software Development Services',
            'usd_amount' => 3500,
            'taxable_amount' => 3500,
            'cgst_amount' => 0,
            'sgst_amount' => 0,
            'igst_amount' => 0,
            'grand_total' => 3500,
            'exchange_rate' => 91.6825,
        ]);

        $invoice->setRelation('items', Collection::make([
            new InvoiceItem([
                'description' => 'Software Development Services',
                'amount' => 3500,
                'sort_order' => 0,
            ]),
        ]));

        return $invoice;
    }

    public static function fromWizardRequest(Request $request, CompanySetting $company): Invoice
    {
        $items = collect($request->input('items', []))
            ->map(function ($item, $index) {
                return [
                    'description' => trim((string) ($item['description'] ?? '')),
                    'amount' => round((float) ($item['amount'] ?? 0), 2),
                    'sort_order' => $index,
                ];
            })
            ->filter(fn ($item) => $item['description'] !== '' && $item['amount'] > 0)
            ->values();

        if ($items->isEmpty()) {
            return static::sampleForCompany($company);
        }

        $totalAmount = $items->sum('amount');
        $defaultPurpose = $items->count() === 1
            ? $items->first()['description']
            : 'Multiple line items';

        $isLocal = $request->input('client_state', 'Foreign') !== 'Foreign';
        $applyGst = $request->boolean('apply_gst') && $isLocal;
        $tax = GstCalculator::calculate($totalAmount, $request->input('client_state', 'Foreign'), $applyGst);

        $invoice = new Invoice([
            'invoice_no' => $request->input('invoice_no', $company->invoice_prefix.'DRAFT'),
            'invoice_date' => $request->input('invoice_date', now()->toDateString()),
            'invoice_type' => $request->input('invoice_type', 'tax_invoice'),
            'status' => InvoiceStatus::Draft,
            'client_name' => $request->input('client_name', 'Client'),
            'client_address' => $request->input('client_address'),
            'client_contact_number' => $request->input('client_contact_number'),
            'client_state' => $request->input('client_state', 'Foreign'),
            'client_gstin' => $request->input('client_gstin'),
            'is_local' => $isLocal,
            'apply_gst' => $applyGst,
            'tax_type' => $tax['tax_type'],
            'purpose_code' => $request->input('purpose_code') ?: $defaultPurpose,
            'usd_amount' => $totalAmount,
            'taxable_amount' => $tax['taxable_amount'],
            'cgst_amount' => $tax['cgst'],
            'sgst_amount' => $tax['sgst'],
            'igst_amount' => $tax['igst'],
            'grand_total' => $tax['grand_total'],
            'exchange_rate' => $isLocal ? 1 : ($request->input('exchange_rate') ?: 1),
        ]);

        $invoice->setRelation('items', $items->map(fn ($item) => new InvoiceItem($item)));

        return $invoice;
    }
}
