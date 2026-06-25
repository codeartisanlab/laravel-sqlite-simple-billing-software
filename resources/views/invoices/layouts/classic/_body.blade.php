@php
    extract(\App\Support\InvoiceDocumentPresenter::context($invoice, $company, $tax, $forPdf ?? false));
@endphp

<div class="invoice-header invoice-header--classic">
    @if($logoSrc)
        <div class="invoice-logo-wrap">
            <img src="{{ $logoSrc }}" alt="Logo" class="invoice-logo">
        </div>
    @endif
    <div class="invoice-company-name">{{ $company->company_name }}</div>
    @if($company->branch_name)
        <div class="invoice-branch-name">{{ $company->branch_name }}</div>
    @endif
    <div class="invoice-type-label">{{ $invoiceTypeLabel }}</div>
    <div class="invoice-company-meta">
        GSTIN: {{ $company->gstin }}
        @if(!$invoice->is_local && $company->lut)
            | LUT: {{ $company->lut }}
        @endif
    </div>
    <div class="invoice-company-address">{{ $company->address }}</div>
</div>

@include('invoices.layouts.shared._bill-to-meta')
@include('invoices.layouts.shared._line-items')
@include('invoices.layouts.shared._gst-summary')
@include('invoices.layouts.shared._lut-export')
@include('invoices.layouts.shared._payment-instructions')
@include('invoices.layouts.shared._signature')
