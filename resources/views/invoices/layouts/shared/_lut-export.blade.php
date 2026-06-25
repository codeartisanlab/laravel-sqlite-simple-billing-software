@if(!$invoice->is_local)
<div class="invoice-info-box invoice-lut-export">
    <strong>Declaration:</strong><br>
    Supply of services meant for export under bond or letter of undertaking (LUT) without payment of integrated tax.<br>
    <span class="invoice-muted">
        LUT Details: <strong>Filed on {{ $company->lut_date }} for FY {{ $company->lut_fy }}</strong>
    </span>
    <hr class="invoice-divider">
    <strong>Foreign Currency Conversion:</strong><br>
    ${{ number_format($invoice->usd_amount, 2) }} @ {{ number_format($invoice->exchange_rate, 4) }} =
    <strong>Rs.{{ number_format($invoice->usd_amount * $invoice->exchange_rate, 2) }}</strong>
</div>
@endif
