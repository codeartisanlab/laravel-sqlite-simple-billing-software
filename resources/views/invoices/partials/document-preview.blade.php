@php
    $layoutView = $invoice->layoutViewFor('screen', $previewLayout ?? null);
@endphp

<div class="invoice-document-preview mx-auto w-full max-w-[210mm]">
    <div class="invoice-document-paper">
        @include($layoutView, compact('invoice', 'company', 'tax'))
    </div>
</div>
