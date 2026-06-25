<div class="invoice-payment-instructions">
    <p><strong>PAYMENT INSTRUCTIONS:</strong></p>
    <p>Beneficiary: <strong>{{ $company->beneficiary }}</strong></p>
    <p>Bank: {{ $company->bank_name }} | Branch: {{ $company->bank_branch }}</p>
    <p>Account No: {{ $company->account_no }} | IFSC: {{ $company->ifsc }}</p>
    <p>SWIFT Code: {{ $company->swift }} | UPI ID: {{ $company->upi }}</p>
</div>
