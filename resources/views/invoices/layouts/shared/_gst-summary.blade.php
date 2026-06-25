@if($invoice->is_local && $invoice->apply_gst)
<div class="invoice-info-box invoice-gst-summary">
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
