@extends('layouts.admin')

@section('title', 'Edit '.$invoice->invoice_no)
@section('page-title', 'Edit draft')
@section('page-subtitle', $invoice->invoice_no)

@section('content')
<div class="glass-panel max-w-4xl p-6">
    <p class="mb-6 text-sm text-amber-700">Draft invoices can be edited. Send from the detail page to lock amounts.</p>

    <form
        action="{{ route('invoices.update', $invoice) }}"
        method="POST"
        enctype="multipart/form-data"
        id="invoiceEditForm"
        class="space-y-6"
        data-preview-url="{{ route('invoices.preview') }}"
        data-default-invoice-layout="{{ $defaultInvoiceLayout }}"
    >
        @csrf
        @method('PUT')

        <div class="grid gap-5 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <label class="glass-label">Invoice number</label>
                <input type="text" name="invoice_no" value="{{ old('invoice_no', $invoice->invoice_no) }}" class="glass-input font-mono" required>
            </div>
            <div>
                <label class="glass-label">Invoice date</label>
                <input type="date" name="invoice_date" value="{{ old('invoice_date', $invoice->invoice_date->format('Y-m-d')) }}" class="glass-input" required>
            </div>
            <div>
                <label class="glass-label">Invoice type</label>
                <select name="invoice_type" class="glass-select">
                    <option value="tax_invoice" @selected(old('invoice_type', $invoice->invoice_type) === 'tax_invoice')>Tax Invoice</option>
                    <option value="proforma_invoice" @selected(old('invoice_type', $invoice->invoice_type) === 'proforma_invoice')>Proforma Invoice</option>
                </select>
            </div>
            <div>
                <label class="glass-label">Client state</label>
                <select name="client_state" class="glass-select">
                    <option value="Foreign" @selected(old('client_state', $invoice->client_state) === 'Foreign')>Foreign</option>
                    <option value="Punjab" @selected(old('client_state', $invoice->client_state) === 'Punjab')>Punjab</option>
                    <option value="Other" @selected(old('client_state', $invoice->client_state) === 'Other')>Other</option>
                </select>
            </div>
            <div>
                <label class="flex items-center gap-2 text-sm text-slate-600">
                    <input type="checkbox" name="apply_gst" value="1" @checked(old('apply_gst', $invoice->apply_gst))>
                    Apply GST
                </label>
            </div>
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label class="glass-label">Client name</label>
                <input type="text" name="client_name" value="{{ old('client_name', $invoice->client_name) }}" class="glass-input" required>
            </div>
            <div>
                <label class="glass-label">Contact</label>
                <input type="text" name="client_contact_number" value="{{ old('client_contact_number', $invoice->client_contact_number) }}" class="glass-input">
            </div>
            <div class="sm:col-span-2">
                <label class="glass-label">Address</label>
                <textarea name="client_address" rows="2" class="glass-input">{{ old('client_address', $invoice->client_address) }}</textarea>
            </div>
            <div>
                <label class="glass-label">Client GSTIN</label>
                <input type="text" name="client_gstin" value="{{ old('client_gstin', $invoice->client_gstin) }}" class="glass-input">
            </div>
            @if(!$invoice->is_local)
            <div>
                <label class="glass-label">Exchange rate</label>
                <input type="number" step="0.0001" name="exchange_rate" value="{{ old('exchange_rate', $invoice->exchange_rate) }}" class="glass-input">
            </div>
            @endif
            <div class="sm:col-span-2">
                <label class="glass-label">Summary</label>
                <input type="text" name="purpose_code" value="{{ old('purpose_code', $invoice->purpose_code) }}" class="glass-input">
            </div>
        </div>

        <div>
            <label class="glass-label">Line items</label>
            <div id="lineItemsContainer" class="space-y-3">
                @foreach(old('items', $invoice->items->toArray()) as $index => $item)
                    <div class="grid gap-3 sm:grid-cols-12">
                        <div class="sm:col-span-8">
                            <input type="text" name="items[{{ $index }}][description]" value="{{ $item['description'] ?? '' }}" class="glass-input" required>
                        </div>
                        <div class="sm:col-span-4">
                            <input type="number" step="0.01" min="0.01" name="items[{{ $index }}][amount]" value="{{ $item['amount'] ?? '' }}" class="glass-input" required>
                        </div>
                    </div>
                @endforeach
            </div>
            <button type="button" id="addItemBtn" class="btn-secondary mt-3 text-xs">+ Add item</button>
        </div>

        @include('partials.invoice-layout-choice', [
            'layouts' => $invoiceLayouts,
            'defaultLayout' => $defaultInvoiceLayout,
            'invoiceLayout' => $invoice->invoice_layout,
            'previewInvoice' => $invoice,
            'previewCompany' => $company,
            'previewTax' => $layoutPreviewTax,
            'previewLayout' => $layoutPreviewLayout,
        ])

        <div class="flex gap-3">
            <button type="submit" class="btn-primary">Update draft</button>
            <a href="{{ route('invoices.show', $invoice) }}" class="btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<script>
document.getElementById('addItemBtn')?.addEventListener('click', function () {
    const container = document.getElementById('lineItemsContainer');
    const index = container.children.length;
    const row = document.createElement('div');
    row.className = 'grid gap-3 sm:grid-cols-12';
    row.innerHTML = `
        <div class="sm:col-span-8"><input type="text" name="items[${index}][description]" class="glass-input" required></div>
        <div class="sm:col-span-4"><input type="number" step="0.01" min="0.01" name="items[${index}][amount]" class="glass-input" required></div>
    `;
    container.appendChild(row);
});
</script>
@endsection
