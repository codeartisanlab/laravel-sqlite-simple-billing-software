<div style="font-family: sans-serif;">
    <h1 style="text-align: center;">TAX INVOICE</h1>
    <hr>
    <div style="float: left;">
        <strong>From:</strong><br>
        Code Artisan Lab (GSTIN: [Your GST])<br>
        LUT: {{ $invoice->lut_number }}
    </div>
    <div style="float: right; text-align: right;">
        <strong>Bill To:</strong><br>
        {{ $invoice->client_name }}<br>
        {{ $invoice->client_address }}
    </div>
    <div style="clear: both; margin-top: 50px;">
        <table width="100%" border="1" cellpadding="10" style="border-collapse: collapse;">
            <thead>
                <tr style="background: #f4f4f4;">
                    <th>Description</th>
                    <th>SAC</th>
                    <th>Total (USD)</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Software Development Services</td>
                    <td>{{ $invoice->sac_code }}</td>
                    <td>${{ number_format($invoice->usd_amount, 2) }}</td>
                </tr>
            </tbody>
        </table>
    </div>
    <p style="margin-top: 30px; font-size: 12px;">
        <strong>Declaration:</strong> Supply of services meant for export under letter of undertaking (LUT) without payment of integrated tax.
    </p>
    <p><strong>GST Value (INR):</strong> ₹{{ number_format($invoice->usd_amount * $invoice->exchange_rate, 2) }} (Rate: {{ $invoice->exchange_rate }})</p>
</div>