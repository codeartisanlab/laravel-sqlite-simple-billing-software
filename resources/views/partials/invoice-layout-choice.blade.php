@php
    $defaultLayout = $defaultLayout ?? 'classic';
    $invoiceLayout = $invoiceLayout ?? null;
    $idPrefix = $idPrefix ?? 'wizard-layout';
    $useCompanyDefault = old('use_company_layout', $invoiceLayout === null ? '1' : '0') === '1';
    $selectedLayout = old('invoice_layout', $invoiceLayout ?? $defaultLayout);
@endphp

<div class="invoice-layout-choice mt-8 space-y-4" data-invoice-layout-choice>
    <div>
        <h3 class="text-sm font-semibold text-slate-900">Document layout</h3>
        <p class="mt-1 text-sm text-slate-500">Use your company default or pick a custom layout for this invoice.</p>
    </div>

    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:gap-6">
        <label class="flex items-center gap-2 text-sm text-slate-700">
            <input
                type="radio"
                name="use_company_layout"
                value="1"
                class="use-company-layout-radio rounded border-slate-300"
                @checked($useCompanyDefault)
            >
            Use company default ({{ \App\Enums\InvoiceLayout::tryFrom($defaultLayout)?->label() ?? 'Classic' }})
        </label>
        <label class="flex items-center gap-2 text-sm text-slate-700">
            <input
                type="radio"
                name="use_company_layout"
                value="0"
                class="use-company-layout-radio rounded border-slate-300"
                @checked(!$useCompanyDefault)
            >
            Custom layout for this invoice
        </label>
    </div>

    <div class="custom-layout-panel {{ $useCompanyDefault ? 'hidden' : '' }}" data-custom-layout-panel>
        @include('partials.invoice-layout-picker', [
            'layouts' => $layouts,
            'name' => 'invoice_layout',
            'selected' => $selectedLayout,
            'idPrefix' => $idPrefix,
        ])

        <label class="mt-4 flex items-center gap-2 text-sm text-slate-600">
            <input
                type="checkbox"
                name="save_layout_as_default"
                value="1"
                class="rounded border-slate-300"
                @checked(old('save_layout_as_default'))
            >
            Save as company default
        </label>
    </div>

    <div class="mt-4">
        @include('partials.invoice-layout-preview-frame', [
            'id' => 'wizardLayoutPreview',
            'invoice' => $previewInvoice ?? null,
            'company' => $previewCompany ?? null,
            'tax' => $previewTax ?? null,
            'previewLayout' => $previewLayout ?? $selectedLayout,
        ])
    </div>
</div>
