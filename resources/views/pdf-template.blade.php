<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: 'Helvetica', 'Arial', sans-serif; font-size: 13px; color: #333; line-height: 1.5; }
        .header { text-align: center; border-bottom: 2px solid #333; padding-bottom: 10px; margin-bottom: 20px; }
        .company-name { font-size: 20px; font-weight: bold; text-transform: uppercase; margin: 0; }
        .details-row { width: 100%; margin-bottom: 20px; }
        .details-row td { width: 50%; vertical-align: top; }
        table.items { width: 100%; border-collapse: collapse; margin-top: 20px; }
        table.items th, table.items td { border: 1px solid #ddd; padding: 10px; text-align: left; }
        table.items th { background-color: #f8f9fa; font-weight: bold; }
        .lut-declaration { margin-top: 30px; padding: 10px; border: 1px dashed #666; background: #fafafa; font-size: 11px; }
        .bank-info { margin-top: 20px; font-size: 11px; color: #555; }
    </style>
</head>
<body>
@php
    $items = $invoice->line_items;
    $baseAmount = (float) $tax['taxable_amount'];
    $cgst = (float) $tax['cgst'];
    $sgst = (float) $tax['sgst'];
    $igst = (float) $tax['igst'];
    $totalTax = (float) $tax['total_tax'];
    $grandTotal = (float) $tax['grand_total'];
    $placeOfSupply = $invoice->is_local ? ($invoice->client_state ?: 'Punjab') . ', India' : 'Riyadh, Saudi Arabia';
    $signatureData = $company->signatureBase64();
    $logoData = $company->logoBase64();
    $halfRate = $company->default_gst_rate / 2;
@endphp

<div class="header">
    @if($logoData)
        <div style="margin-bottom: 8px;">
            <img src="{{ $logoData }}" alt="Logo" style="height: 60px; width: auto;">
        </div>
    @endif
    <div class="company-name">{{ $company->company_name }}</div>
    @if($company->branch_name)
        <div style="font-size: 14px; font-weight: bold; margin-top: 2px;">{{ $company->branch_name }}</div>
    @endif
    <div style="font-size: 16px; font-weight: bold; margin-top: 4px;">
        {{ $invoice->invoice_type === 'proforma_invoice' ? 'PROFORMA INVOICE' : 'TAX INVOICE' }}
    </div>
    <div>
        GSTIN: {{ $company->gstin }}
        @if(!$invoice->is_local && $company->lut)
            | LUT: {{ $company->lut }}
        @endif
    </div>
    <div>{{ $company->address }}</div>
</div>

<table class="details-row">
    <tr>
        <td>
            <strong>BILL TO:</strong><br>
            {{ $invoice->client_name }}<br>
            @if($invoice->client_contact_number)
                <strong>Contact:</strong> {{ $invoice->client_contact_number }}<br>
            @endif
            @if($invoice->is_local && $invoice->client_gstin)
                <strong>GSTIN:</strong> {{ $invoice->client_gstin }}<br>
            @endif
            {!! nl2br(e($invoice->client_address ?? '')) !!}
        </td>
        <td style="text-align: right;">
            <strong>INVOICE NO:</strong> {{ $invoice->invoice_no }}<br>
            <strong>DATE:</strong> {{ $invoice->invoice_date->format('d-M-Y') }}<br>
            <strong>PLACE OF SUPPLY:</strong> {{ $placeOfSupply }}
        </td>
    </tr>
</table>

<table class="items">
    <thead>
        <tr>
            <th style="width: 50px;">#</th>
            <th>Description</th>
            <th>SAC</th>
            <th style="text-align: right;">Taxable Value</th>
        </tr>
    </thead>
    <tbody>
        @foreach($items as $item)
            <tr>
                <td>{{ $loop->iteration }}</td>
                <td>{{ $item->description }}</td>
                <td>998313</td>
                <td style="text-align: right;">{{ $invoice->is_local ? 'Rs.' : '$' }}{{ number_format((float) $item->amount, 2) }}</td>
            </tr>
        @endforeach

        @if($invoice->apply_gst && $invoice->tax_type === 'CGST_SGST')
            <tr>
                <td colspan="3" style="text-align: right;">CGST ({{ $halfRate }}%)</td>
                <td style="text-align: right;">Rs.{{ number_format($cgst, 2) }}</td>
            </tr>
            <tr>
                <td colspan="3" style="text-align: right;">SGST ({{ $halfRate }}%)</td>
                <td style="text-align: right;">Rs.{{ number_format($sgst, 2) }}</td>
            </tr>
        @elseif($invoice->apply_gst && $invoice->tax_type === 'IGST')
            <tr>
                <td colspan="3" style="text-align: right;">IGST ({{ $company->default_gst_rate }}%)</td>
                <td style="text-align: right;">Rs.{{ number_format($igst, 2) }}</td>
            </tr>
        @endif

        <tr style="background: #f4f4f4;">
            <td colspan="3" style="text-align: right;"><strong>Grand Total</strong></td>
            <td style="text-align: right;">
                <strong>{{ $invoice->is_local ? 'Rs.' : '$' }}{{ number_format($grandTotal, 2) }}</strong>
            </td>
        </tr>
    </tbody>
</table>

@if($invoice->is_local && $invoice->apply_gst)
<div class="lut-declaration" style="margin-top: 20px; font-size: 11px; border: 1px solid #ddd; padding: 10px; background-color: #f9f9f9;">
    <strong>GST Calculation:</strong><br>
    Taxable Value: <strong>Rs.{{ number_format($baseAmount, 2) }}</strong><br>
    @if($invoice->tax_type === 'CGST_SGST')
        CGST @ {{ $halfRate }}%: <strong>Rs.{{ number_format($cgst, 2) }}</strong><br>
        SGST @ {{ $halfRate }}%: <strong>Rs.{{ number_format($sgst, 2) }}</strong><br>
    @elseif($invoice->tax_type === 'IGST')
        IGST @ {{ $company->default_gst_rate }}%: <strong>Rs.{{ number_format($igst, 2) }}</strong><br>
    @endif
    Invoice Total: <strong>Rs.{{ number_format($grandTotal, 2) }}</strong>
</div>
@endif

@if(!$invoice->is_local)
<div class="lut-declaration" style="margin-top: 20px; font-size: 11px; border: 1px solid #ddd; padding: 10px; background-color: #f9f9f9;">
    <strong>Declaration:</strong><br>
    Supply of services meant for export under bond or letter of undertaking (LUT) without payment of integrated tax. <br>
    <span style="color: #555;">
        LUT Details: <strong>Filed on {{ $company->lut_date }} for FY {{ $company->lut_fy }}</strong>
    </span>
    <hr style="margin: 5px 0; border: 0; border-top: 1px solid #eee;">
    <strong>Foreign Currency Conversion:</strong><br>
    ${{ number_format($invoice->usd_amount, 2) }} @ {{ number_format($invoice->exchange_rate, 4) }} =
    <strong>Rs.{{ number_format($invoice->usd_amount * $invoice->exchange_rate, 2) }}</strong>
</div>
@endif

<div class="payment-instructions">
    <p><strong>PAYMENT INSTRUCTIONS:</strong></p>
    <p>Beneficiary: <strong>{{ $company->beneficiary }}</strong></p>
    <p>Bank: {{ $company->bank_name }} | Branch: {{ $company->bank_branch }}</p>
    <p>Account No: {{ $company->account_no }} | IFSC: {{ $company->ifsc }}</p>
    <p>SWIFT Code: {{ $company->swift }} | UPI ID: {{ $company->upi }}</p>
</div>

<div style="margin-top: 50px; text-align: right;">
    <div style="display: inline-block; text-align: center;">
        <p style="margin-bottom: 40px;">For <strong>{{ $company->company_name }}</strong></p>
        @if($signatureData)
            <div style="height: 70px; margin-bottom: 6px;">
                <img src="{{ $signatureData }}" alt="Signature" style="height: 70px; width: auto;">
            </div>
        @endif

        <div style="border-top: 1px solid #000; width: 200px; margin-top: 10px;"></div>
        <p style="font-size: 12px;">Authorized Signatory</p>
    </div>
</div>

<div style="margin-top: 20px; font-size: 10px; color: #888; text-align: center;">
    This is a computer-generated invoice and does not require a physical signature.
</div>

</body>
</html>
