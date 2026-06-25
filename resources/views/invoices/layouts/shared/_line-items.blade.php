<table class="invoice-items-table">
    <thead>
        <tr>
            <th style="width: 50px;">#</th>
            <th>Description</th>
            <th>SAC</th>
            <th class="text-right">Taxable Value</th>
        </tr>
    </thead>
    <tbody>
        @foreach($items as $item)
            <tr>
                <td>{{ $loop->iteration }}</td>
                <td>{{ $item->description }}</td>
                <td>998313</td>
                <td class="text-right">{{ $currencySymbol }}{{ number_format((float) $item->amount, 2) }}</td>
            </tr>
        @endforeach

        @if($invoice->apply_gst && $invoice->tax_type === 'CGST_SGST')
            <tr>
                <td colspan="3" class="text-right">CGST ({{ $halfRate }}%)</td>
                <td class="text-right">Rs.{{ number_format($cgst, 2) }}</td>
            </tr>
            <tr>
                <td colspan="3" class="text-right">SGST ({{ $halfRate }}%)</td>
                <td class="text-right">Rs.{{ number_format($sgst, 2) }}</td>
            </tr>
        @elseif($invoice->apply_gst && $invoice->tax_type === 'IGST')
            <tr>
                <td colspan="3" class="text-right">IGST ({{ $company->default_gst_rate }}%)</td>
                <td class="text-right">Rs.{{ number_format($igst, 2) }}</td>
            </tr>
        @endif

        <tr class="invoice-grand-total-row">
            <td colspan="3" class="text-right"><strong>Grand Total</strong></td>
            <td class="text-right">
                <strong>{{ $currencySymbol }}{{ number_format($grandTotal, 2) }}</strong>
            </td>
        </tr>
    </tbody>
</table>
