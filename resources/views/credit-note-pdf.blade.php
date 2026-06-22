<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: Helvetica, Arial, sans-serif; font-size: 13px; color: #333; }
        .header { text-align: center; border-bottom: 2px solid #333; padding-bottom: 10px; margin-bottom: 20px; }
        table.items { width: 100%; border-collapse: collapse; margin-top: 20px; }
        table.items th, table.items td { border: 1px solid #ddd; padding: 8px; }
    </style>
</head>
<body>
@php
    $items = $creditNote->items;
    $invoice = $creditNote->invoice;
    $currency = $creditNote->is_local ? 'Rs.' : '$';
@endphp

<div class="header">
    <div style="font-size: 20px; font-weight: bold;">{{ $company->company_name }}</div>
    <div style="font-size: 16px; font-weight: bold; margin-top: 4px;">CREDIT NOTE</div>
    <div>GSTIN: {{ $company->gstin }}</div>
</div>

<table width="100%">
    <tr>
        <td>
            <strong>CREDIT TO:</strong><br>
            {{ $creditNote->client_name }}<br>
            {!! nl2br(e($creditNote->client_address ?? '')) !!}
        </td>
        <td style="text-align: right;">
            <strong>NOTE NO:</strong> {{ $creditNote->note_no }}<br>
            <strong>DATE:</strong> {{ $creditNote->note_date->format('d-M-Y') }}<br>
            <strong>ORIGINAL INVOICE:</strong> {{ $invoice->invoice_no }}
        </td>
    </tr>
</table>

@if($creditNote->reason)
<p style="margin-top: 16px;"><strong>Reason:</strong> {{ $creditNote->reason }}</p>
@endif

<table class="items">
    <thead>
        <tr>
            <th>#</th>
            <th>Description</th>
            <th style="text-align: right;">Amount</th>
        </tr>
    </thead>
    <tbody>
        @foreach($items as $item)
            <tr>
                <td>{{ $loop->iteration }}</td>
                <td>{{ $item->description }}</td>
                <td style="text-align: right;">{{ $currency }}{{ number_format($item->amount, 2) }}</td>
            </tr>
        @endforeach
        @if($creditNote->apply_gst && $creditNote->tax_type === 'CGST_SGST')
            <tr><td colspan="2" style="text-align: right;">CGST</td><td style="text-align: right;">Rs.{{ number_format($tax['cgst'], 2) }}</td></tr>
            <tr><td colspan="2" style="text-align: right;">SGST</td><td style="text-align: right;">Rs.{{ number_format($tax['sgst'], 2) }}</td></tr>
        @elseif($creditNote->apply_gst && $creditNote->tax_type === 'IGST')
            <tr><td colspan="2" style="text-align: right;">IGST</td><td style="text-align: right;">Rs.{{ number_format($tax['igst'], 2) }}</td></tr>
        @endif
        <tr style="background: #f4f4f4;">
            <td colspan="2" style="text-align: right;"><strong>Credit Total</strong></td>
            <td style="text-align: right;"><strong>{{ $currency }}{{ number_format($tax['grand_total'], 2) }}</strong></td>
        </tr>
    </tbody>
</table>

<p style="margin-top: 30px; font-size: 11px; color: #666;">This credit note reduces the balance against invoice {{ $invoice->invoice_no }}.</p>
</body>
</html>
