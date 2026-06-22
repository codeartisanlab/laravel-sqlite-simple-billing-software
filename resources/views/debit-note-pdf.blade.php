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
    $items = $debitNote->items;
    $invoice = $debitNote->invoice;
    $currency = $debitNote->is_local ? 'Rs.' : '$';
@endphp

<div class="header">
    <div style="font-size: 20px; font-weight: bold;">{{ $company->company_name }}</div>
    <div style="font-size: 16px; font-weight: bold; margin-top: 4px;">DEBIT NOTE</div>
    <div>GSTIN: {{ $company->gstin }}</div>
</div>

<table width="100%">
    <tr>
        <td>
            <strong>DEBIT TO:</strong><br>
            {{ $debitNote->client_name }}<br>
            {!! nl2br(e($debitNote->client_address ?? '')) !!}
        </td>
        <td style="text-align: right;">
            <strong>NOTE NO:</strong> {{ $debitNote->note_no }}<br>
            <strong>DATE:</strong> {{ $debitNote->note_date->format('d-M-Y') }}<br>
            <strong>ORIGINAL INVOICE:</strong> {{ $invoice->invoice_no }}
        </td>
    </tr>
</table>

@if($debitNote->reason)
<p style="margin-top: 16px;"><strong>Reason:</strong> {{ $debitNote->reason }}</p>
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
        @if($debitNote->apply_gst && $debitNote->tax_type === 'CGST_SGST')
            <tr><td colspan="2" style="text-align: right;">CGST</td><td style="text-align: right;">Rs.{{ number_format($tax['cgst'], 2) }}</td></tr>
            <tr><td colspan="2" style="text-align: right;">SGST</td><td style="text-align: right;">Rs.{{ number_format($tax['sgst'], 2) }}</td></tr>
        @elseif($debitNote->apply_gst && $debitNote->tax_type === 'IGST')
            <tr><td colspan="2" style="text-align: right;">IGST</td><td style="text-align: right;">Rs.{{ number_format($tax['igst'], 2) }}</td></tr>
        @endif
        <tr style="background: #f4f4f4;">
            <td colspan="2" style="text-align: right;"><strong>Debit Total</strong></td>
            <td style="text-align: right;"><strong>{{ $currency }}{{ number_format($tax['grand_total'], 2) }}</strong></td>
        </tr>
    </tbody>
</table>

<p style="margin-top: 30px; font-size: 11px; color: #666;">This debit note increases the balance against invoice {{ $invoice->invoice_no }}.</p>
</body>
</html>
