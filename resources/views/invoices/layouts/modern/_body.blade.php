@php
    extract(\App\Support\InvoiceDocumentPresenter::context($invoice, $company, $tax, $forPdf ?? false));
@endphp

<div class="invoice-accent-bar"></div>

<div class="invoice-header invoice-header--modern">
    <div class="invoice-header-left">
        @if($logoSrc)
            <div class="invoice-logo-wrap">
                <img src="{{ $logoSrc }}" alt="Logo" class="invoice-logo">
            </div>
        @endif
        <div class="invoice-company-name">{{ $company->company_name }}</div>
        @if($company->branch_name)
            <div class="invoice-branch-name">{{ $company->branch_name }}</div>
        @endif
        <div class="invoice-company-meta">
            GSTIN: {{ $company->gstin }}
            @if(!$invoice->is_local && $company->lut)
                | LUT: {{ $company->lut }}
            @endif
        </div>
        <div class="invoice-company-address">{{ $company->address }}</div>
    </div>
    <div class="invoice-header-right text-right">
        <div class="invoice-type-label">{{ $invoiceTypeLabel }}</div>
        <p><strong>INVOICE NO:</strong> {{ $invoice->invoice_no }}</p>
        <p><strong>DATE:</strong> {{ $invoice->invoice_date->format('d-M-Y') }}</p>
        <p><strong>PLACE OF SUPPLY:</strong> {{ $placeOfSupply }}</p>
    </div>
</div>

<div class="invoice-bill-to-modern">
    <strong>BILL TO:</strong><br>
    {{ $invoice->client_name }}<br>
    @if($invoice->client_contact_number)
        <strong>Contact:</strong> {{ $invoice->client_contact_number }}<br>
    @endif
    @if($invoice->is_local && $invoice->client_gstin)
        <strong>GSTIN:</strong> {{ $invoice->client_gstin }}<br>
    @endif
    {!! nl2br(e($invoice->client_address ?? '')) !!}
</div>

@include('invoices.layouts.shared._line-items')
@include('invoices.layouts.shared._gst-summary')
@include('invoices.layouts.shared._lut-export')
@include('invoices.layouts.shared._payment-instructions')
@include('invoices.layouts.shared._signature')
