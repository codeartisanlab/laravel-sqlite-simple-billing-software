<div class="invoice-signature-block">
    <div class="invoice-signature-inner">
        <p class="invoice-signature-for">For <strong>{{ $company->company_name }}</strong></p>
        @if($signatureSrc)
            <div class="invoice-signature-image-wrap">
                <img src="{{ $signatureSrc }}" alt="Signature" class="invoice-signature-image">
            </div>
        @endif
        <div class="invoice-signature-line"></div>
        <p class="invoice-signature-label">Authorized Signatory</p>
    </div>
</div>

<div class="invoice-footer-disclaimer">
    This is a computer-generated invoice and does not require a physical signature.
</div>
