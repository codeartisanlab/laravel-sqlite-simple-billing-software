@extends('layouts.admin')

@section('title', 'Settings')
@section('page-title', 'Settings')
@section('page-subtitle', 'Company master, branding, and data backup')

@section('content')
<div class="grid gap-6 lg:grid-cols-3">
    <div class="lg:col-span-2 space-y-6">
        <form
            action="{{ route('settings.update') }}"
            method="POST"
            enctype="multipart/form-data"
            id="settingsForm"
            class="space-y-6"
            data-layout-preview-url="{{ route('settings.layout-preview') }}"
            data-initial-layout="{{ old('invoice_layout', $settings->invoice_layout ?? 'classic') }}"
        >
            @csrf
            @method('PUT')

            <div class="glass-panel p-6">
                <h2 class="mb-1 text-base font-semibold text-slate-900">Company identity</h2>
                <p class="mb-4 text-sm text-slate-500">Legal name and address shown on invoices and reports.</p>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="glass-label">Company name</label>
                        <input type="text" name="company_name" value="{{ old('company_name', $settings->company_name) }}" class="glass-input" required>
                    </div>
                    <div>
                        <label class="glass-label">GSTIN</label>
                        <input type="text" name="gstin" value="{{ old('gstin', $settings->gstin) }}" class="glass-input">
                    </div>
                    <div>
                        <label class="glass-label">Branch name</label>
                        <input type="text" name="branch_name" value="{{ old('branch_name', $settings->branch_name) }}" class="glass-input">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="glass-label">Address</label>
                        <textarea name="address" class="glass-input" rows="2">{{ old('address', $settings->address) }}</textarea>
                    </div>
                </div>
            </div>

            <div class="glass-panel p-6">
                <h2 class="mb-1 text-base font-semibold text-slate-900">Export compliance (LUT)</h2>
                <p class="mb-4 text-sm text-slate-500">Letter of undertaking details for export invoices.</p>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="glass-label">LUT number</label>
                        <input type="text" name="lut" value="{{ old('lut', $settings->lut) }}" class="glass-input">
                    </div>
                    <div>
                        <label class="glass-label">LUT date</label>
                        <input type="text" name="lut_date" value="{{ old('lut_date', $settings->lut_date) }}" class="glass-input">
                    </div>
                    <div>
                        <label class="glass-label">LUT financial year</label>
                        <input type="text" name="lut_fy" value="{{ old('lut_fy', $settings->lut_fy) }}" class="glass-input">
                    </div>
                </div>
            </div>

            <div class="glass-panel p-6">
                <h2 class="mb-1 text-base font-semibold text-slate-900">Branding</h2>
                <p class="mb-4 text-sm text-slate-500">Logo and signature printed on invoice documents.</p>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="glass-label">Company logo</label>
                        <input type="file" name="logo" accept="image/*" class="glass-input">
                        @if($settings->logo_path)
                            <img src="{{ $settings->logoUrl() }}" alt="Logo" class="mt-3 h-16 rounded-lg border border-slate-200">
                        @endif
                    </div>
                    <div>
                        <label class="glass-label">Authorized signature</label>
                        <input type="file" name="signature" accept="image/*" class="glass-input">
                        @if($settings->signature_path)
                            <img src="{{ $settings->signatureUrl() }}" alt="Signature" class="mt-3 h-16 rounded-lg border border-slate-200 bg-slate-50">
                        @endif
                    </div>
                </div>
            </div>

            <div class="glass-panel p-6">
                <h2 class="mb-1 text-base font-semibold text-slate-900">Payment instructions</h2>
                <p class="mb-4 text-sm text-slate-500">Bank and UPI details shown on invoices.</p>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="glass-label">Beneficiary</label>
                        <input type="text" name="beneficiary" value="{{ old('beneficiary', $settings->beneficiary) }}" class="glass-input">
                    </div>
                    <div>
                        <label class="glass-label">Bank name</label>
                        <input type="text" name="bank_name" value="{{ old('bank_name', $settings->bank_name) }}" class="glass-input">
                    </div>
                    <div>
                        <label class="glass-label">Branch</label>
                        <input type="text" name="bank_branch" value="{{ old('bank_branch', $settings->bank_branch) }}" class="glass-input">
                    </div>
                    <div>
                        <label class="glass-label">Account number</label>
                        <input type="text" name="account_no" value="{{ old('account_no', $settings->account_no) }}" class="glass-input">
                    </div>
                    <div>
                        <label class="glass-label">IFSC</label>
                        <input type="text" name="ifsc" value="{{ old('ifsc', $settings->ifsc) }}" class="glass-input">
                    </div>
                    <div>
                        <label class="glass-label">SWIFT</label>
                        <input type="text" name="swift" value="{{ old('swift', $settings->swift) }}" class="glass-input">
                    </div>
                    <div>
                        <label class="glass-label">UPI ID</label>
                        <input type="text" name="upi" value="{{ old('upi', $settings->upi) }}" class="glass-input">
                    </div>
                </div>
            </div>

            <div class="glass-panel p-6">
                <h2 class="mb-1 text-base font-semibold text-slate-900">Invoice defaults</h2>
                <p class="mb-4 text-sm text-slate-500">Numbering, tax defaults, and the default document layout.</p>
                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <label class="glass-label">Invoice prefix</label>
                        <input type="text" name="invoice_prefix" value="{{ old('invoice_prefix', $settings->invoice_prefix) }}" class="glass-input" required>
                    </div>
                    <div>
                        <label class="glass-label">Financial year</label>
                        <input type="text" name="financial_year" value="{{ old('financial_year', $settings->financial_year) }}" class="glass-input" required>
                    </div>
                    <div>
                        <label class="glass-label">Default GST rate (%)</label>
                        <input type="number" step="0.01" name="default_gst_rate" value="{{ old('default_gst_rate', $settings->default_gst_rate) }}" class="glass-input" required>
                    </div>
                </div>

                <div class="mt-8">
                    <h3 class="mb-1 text-sm font-semibold text-slate-900">Invoice layout</h3>
                    <p class="mb-4 text-sm text-slate-500">Choose how invoices appear on screen and in PDF downloads. This preview uses sample line items. New invoices use this layout unless overridden during creation.</p>

                    <div class="mt-8 space-y-6">
                        <div>
                            @include('partials.invoice-layout-picker', [
                                'layouts' => $invoiceLayouts,
                                'name' => 'invoice_layout',
                                'selected' => old('invoice_layout', $settings->invoice_layout ?? 'classic'),
                                'idPrefix' => 'settings-layout',
                            ])
                        </div>
                        <div>
                            @include('partials.invoice-layout-preview-frame', [
                                'id' => 'settingsLayoutPreview',
                                'invoice' => $layoutPreviewInvoice,
                                'company' => $settings,
                                'tax' => $layoutPreviewTax,
                                'previewLayout' => $layoutPreviewLayout,
                            ])
                        </div>
                    </div>
                </div>
            </div>

            <button type="submit" class="btn-primary">Save settings</button>
        </form>
    </div>

    <div class="space-y-6">
        <div class="glass-panel p-6">
            <h2 class="mb-2 text-base font-semibold text-slate-900">Backup & restore</h2>
            <p class="mb-4 text-sm text-slate-500">Export or import all clients, invoices, and settings as JSON.</p>

            <a href="{{ route('settings.export') }}" class="btn-secondary mb-4 block w-full text-center">Export JSON backup</a>

            <form action="{{ route('settings.import') }}" method="POST" enctype="multipart/form-data" class="space-y-3">
                @csrf
                <input type="file" name="backup_file" accept=".json" class="glass-input" required>
                <label class="flex items-center gap-2 text-sm text-slate-600">
                    <input type="checkbox" name="replace_settings" value="1" class="rounded border-slate-300 bg-white">
                    Replace master settings
                </label>
                <button type="submit" class="btn-success w-full" onclick="return confirm('Import backup data? Existing records with same keys will be updated.')">Import backup</button>
            </form>
        </div>
    </div>
</div>
@endsection
