<?php

namespace App\Support;

use App\Models\CompanySetting;
use App\Models\Invoice;

class InvoiceDocumentPresenter
{
    /**
     * @param  array<string, mixed>  $tax
     * @return array<string, mixed>
     */
    public static function context(Invoice $invoice, CompanySetting $company, array $tax, bool $forPdf = false): array
    {
        return [
            'invoice' => $invoice,
            'company' => $company,
            'tax' => $tax,
            'forPdf' => $forPdf,
            'items' => $invoice->line_items,
            'baseAmount' => (float) $tax['taxable_amount'],
            'cgst' => (float) $tax['cgst'],
            'sgst' => (float) $tax['sgst'],
            'igst' => (float) $tax['igst'],
            'totalTax' => (float) $tax['total_tax'],
            'grandTotal' => (float) $tax['grand_total'],
            'placeOfSupply' => $invoice->is_local
                ? ($invoice->client_state ?: 'Punjab').', India'
                : 'Riyadh, Saudi Arabia',
            'halfRate' => $company->default_gst_rate / 2,
            'logoSrc' => $forPdf ? $company->logoBase64() : $company->logoUrl(),
            'signatureSrc' => $forPdf ? $company->signatureBase64() : $company->signatureUrl(),
            'currencySymbol' => $invoice->is_local ? 'Rs.' : '$',
            'invoiceTypeLabel' => $invoice->invoice_type === 'proforma_invoice'
                ? 'PROFORMA INVOICE'
                : 'TAX INVOICE',
        ];
    }
}
