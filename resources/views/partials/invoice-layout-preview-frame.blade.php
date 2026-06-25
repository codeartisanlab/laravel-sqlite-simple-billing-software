@php
    $id = $id ?? 'invoiceLayoutPreview';
    $loading = $loading ?? false;
@endphp

<div class="invoice-layout-preview-shell rounded-xl border border-slate-200 bg-slate-50/80 p-3">
    <div class="mb-2 flex items-center justify-between">
        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Preview</p>
        <span
            id="{{ $id }}Loading"
            class="text-xs text-slate-400 {{ $loading ? '' : 'hidden' }}"
            aria-live="polite"
        >Updating…</span>
    </div>
    <div
        id="{{ $id }}"
        class="invoice-layout-preview-content overflow-auto rounded-lg bg-white shadow-inner"
    >
        @if(isset($invoice) && isset($company) && isset($tax))
            <div class="invoice-layout-preview-scaler">
                @include('invoices.partials.document-preview', [
                    'invoice' => $invoice,
                    'company' => $company,
                    'tax' => $tax,
                    'previewLayout' => $previewLayout ?? null,
                ])
            </div>
        @endif
    </div>
</div>
