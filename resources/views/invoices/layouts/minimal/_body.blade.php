@php
    extract(\App\Support\InvoiceDocumentPresenter::context($invoice, $company, $tax, $forPdf ?? false));
@endphp

<div class="invoice-header invoice-header--minimal">
    <div class="invoice-header-top">
        @if($logoSrc)
            <img src="{{ $logoSrc }}" alt="Logo" class="invoice-logo">
        @endif
        <div>
            <div class="invoice-company-name">{{ $company->company_name }}</div>
            <div class="invoice-type-label">{{ $invoiceTypeLabel }}</div>
        </div>
    </div>
    <div class="invoice-minimal-meta">
        <span><strong>No.</strong> {{ $invoice->invoice_no }}</span>
        <span><strong>Date</strong> {{ $invoice->invoice_date->format('d M Y') }}</span>
        <span><strong>GSTIN</strong> {{ $company->gstin }}</span>
        @if(!$invoice->is_local && $company->lut)
            <span><strong>LUT</strong> {{ $company->lut }}</span>
        @endif
    </div>
    @if($company->address)
        <div class="invoice-company-address">{{ $company->address }}</div>
    @endif
</div>

<div class="invoice-minimal-parties">
    <div>
        <p class="invoice-section-label">Bill to</p>
        <p class="invoice-party-name">{{ $invoice->client_name }}</p>
        @if($invoice->client_contact_number)
            <p>{{ $invoice->client_contact_number }}</p>
        @endif
        @if($invoice->is_local && $invoice->client_gstin)
            <p>GSTIN: {{ $invoice->client_gstin }}</p>
        @endif
        <p>{!! nl2br(e($invoice->client_address ?? '')) !!}</p>
    </div>
    <div class="text-right">
        <p class="invoice-section-label">Place of supply</p>
        <p>{{ $placeOfSupply }}</p>
    </div>
</div>

@include('invoices.layouts.shared._line-items')
@include('invoices.layouts.shared._gst-summary')
@include('invoices.layouts.shared._lut-export')
@include('invoices.layouts.shared._payment-instructions')
@include('invoices.layouts.shared._signature')
