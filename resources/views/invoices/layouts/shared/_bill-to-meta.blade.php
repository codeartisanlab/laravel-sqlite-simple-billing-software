<table class="invoice-details-row">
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
        <td class="text-right">
            <strong>INVOICE NO:</strong> {{ $invoice->invoice_no }}<br>
            <strong>DATE:</strong> {{ $invoice->invoice_date->format('d-M-Y') }}<br>
            <strong>PLACE OF SUPPLY:</strong> {{ $placeOfSupply }}
        </td>
    </tr>
</table>
