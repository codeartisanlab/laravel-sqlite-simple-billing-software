@extends('layouts.admin')

@section('title', 'New Invoice')
@section('page-title', 'New Invoice')
@section('main-class', 'w-full')

@push('head')
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800" rel="stylesheet">
@endpush

@section('content')
<div
    class="invoice-wizard"
    id="invoiceWizard"
    data-store-url="{{ route('invoices.store') }}"
    data-preview-url="{{ route('invoices.preview') }}"
    data-default-invoice-layout="{{ $defaultInvoiceLayout }}"
    data-redirect-url="{{ route('invoices.index') }}"
    data-clients='@json($clientOptions)'
    data-default-gst-rate="{{ $defaultGstRate }}"
>
    <div class="wizard-glass-shell w-full overflow-hidden">
        {{-- Stepper --}}
        <div class="border-b border-slate-200 px-4 py-5 sm:px-8 sm:py-6">
            <div class="mb-5 grid grid-cols-4 gap-1 sm:flex sm:justify-between sm:gap-4">
                @foreach ([
                    ['num' => 1, 'label' => 'Invoice'],
                    ['num' => 2, 'label' => 'Client'],
                    ['num' => 3, 'label' => 'Items'],
                    ['num' => 4, 'label' => 'Review'],
                ] as $step)
                    <div class="wizard-step-pill {{ $step['num'] === 1 ? 'wizard-step-active' : '' }}" data-step-pill="{{ $step['num'] }}">
                        <div class="wizard-step-circle">{{ $step['num'] }}</div>
                        <span class="wizard-step-label">{{ $step['label'] }}</span>
                    </div>
                @endforeach
            </div>
            <div class="wizard-progress-track">
                <div class="wizard-progress-fill" id="wizardProgressFill" style="width: 25%"></div>
            </div>
        </div>

        <div id="wizardBanner" class="hidden px-6 pt-4 sm:px-8"></div>

        <form id="invoiceForm" enctype="multipart/form-data">
            @csrf

            <div class="px-4 py-6 sm:px-8 sm:py-8 lg:px-10">
                {{-- Step 1: Invoice Details --}}
                <div class="wizard-panel" data-step-panel="1">
                    <h2 class="wizard-step-title">Invoice details</h2>
                    <p class="wizard-step-subtitle">Set up the basic invoice information.</p>

                    <div class="mt-8 grid w-full gap-5 sm:grid-cols-2 lg:grid-cols-3">
                        <div class="sm:col-span-2 lg:col-span-3">
                            <label class="wizard-label" for="invoice_no">Invoice number</label>
                            <input type="text" name="invoice_no" id="invoice_no" value="{{ $suggestedInvoiceNo }}" class="clay-input font-mono" placeholder="e.g. CAL/25-26/015" required>
                            <p class="wizard-hint">You can edit this manually.</p>
                        </div>
                        <div>
                            <label class="wizard-label" for="invoice_date">Invoice date</label>
                            <input type="date" name="invoice_date" id="invoice_date" value="{{ date('Y-m-d') }}" class="clay-input" required>
                        </div>
                        <div>
                            <label class="wizard-label" for="invoiceTypeField">Invoice type</label>
                            <select name="invoice_type" id="invoiceTypeField" class="clay-select">
                                <option value="tax_invoice">Tax Invoice</option>
                                <option value="proforma_invoice">Proforma Invoice</option>
                            </select>
                        </div>
                        <div class="sm:col-span-2 lg:col-span-3">
                            <label class="wizard-label" for="stateSelect">Client state (for tax)</label>
                            <select name="client_state" id="stateSelect" class="clay-select">
                                <option value="Foreign">Foreign (Export — 0% tax)</option>
                                <option value="Punjab">Punjab (Local — CGST+SGST)</option>
                                <option value="Other">Other state (IGST)</option>
                            </select>
                        </div>
                        <div id="applyGstWrapper" class="hidden sm:col-span-2 lg:col-span-3">
                            <label class="wizard-label">GST on invoice</label>
                            <label class="flex items-center gap-3 text-base font-medium text-slate-700">
                                <input type="checkbox" id="applyGstField" name="apply_gst" value="1" class="h-5 w-5 rounded border-slate-300 bg-white text-orange-500 focus:ring-orange-400/30">
                                Apply GST to this invoice
                            </label>
                            <p class="wizard-hint">Client GST can be saved without charging GST.</p>
                        </div>
                    </div>
                </div>

                {{-- Step 2: Client --}}
                <div class="wizard-panel hidden" data-step-panel="2">
                    <h2 class="wizard-step-title">Client information</h2>
                    <p class="wizard-step-subtitle">Who is this invoice for?</p>

                    <div class="mt-8 grid w-full gap-5 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label class="wizard-label" for="savedClientSelect">Saved clients</label>
                            <select id="savedClientSelect" class="clay-select">
                                <option value="">Select a saved client</option>
                                @foreach($clients as $client)
                                    <option value="{{ $client->id }}">{{ $client->name }}</option>
                                @endforeach
                            </select>
                            <p class="wizard-hint">Choosing a client auto-fills their details.</p>
                        </div>
                        <div>
                            <label class="wizard-label" for="clientNameField">Client name (Bill To)</label>
                            <input type="text" name="client_name" id="clientNameField" class="clay-input" placeholder="e.g. ALDALLAL ALJADEED FOR IT HOLDING" required>
                        </div>
                        <div>
                            <label class="wizard-label" for="clientContactField">Contact number</label>
                            <input type="text" name="client_contact_number" id="clientContactField" class="clay-input" placeholder="e.g. +966 50 123 4567">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="wizard-label" for="addrField">Address</label>
                            <textarea name="client_address" id="addrField" class="clay-input" rows="3" placeholder="Riyadh, Saudi Arabia"></textarea>
                        </div>
                        <div id="gstinWrapper" class="hidden sm:col-span-2">
                            <label class="wizard-label" for="gstinField">Client GSTIN</label>
                            <input type="text" name="client_gstin" id="gstinField" class="clay-input" placeholder="e.g. 03ABCDE1234F1Z5">
                            <p class="wizard-hint">Required for Indian clients with GST.</p>
                        </div>
                    </div>
                </div>

                {{-- Step 3: Line Items --}}
                <div class="wizard-panel hidden" data-step-panel="3">
                    <h2 class="wizard-step-title">Line items</h2>
                    <p class="wizard-step-subtitle">Add the services or products on this invoice.</p>

                    <div class="mt-8 w-full">
                        <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <p class="text-sm font-semibold text-slate-500">Items</p>
                            <button type="button" id="addItemBtn" class="btn-cta-accent">+ Add item</button>
                        </div>

                        <div id="lineItemsContainer" class="space-y-4">
                            <div class="line-item-row clay-surface p-4">
                                <div class="grid gap-4 lg:grid-cols-12 lg:items-end">
                                    <div class="lg:col-span-7">
                                        <label class="wizard-label">Description</label>
                                        <input type="text" name="items[0][description]" class="clay-input" value="Software Development Services" placeholder="Item description" required>
                                    </div>
                                    <div class="lg:col-span-4">
                                        <label class="wizard-label item-amount-label text-orange-600">Amount (USD)</label>
                                        <div class="flex">
                                            <span class="item-currency-symbol flex items-center rounded-l-2xl border border-r-0 border-slate-200 bg-slate-50 px-3 text-sm font-bold text-slate-500">$</span>
                                            <input type="number" step="0.01" min="0.01" name="items[0][amount]" class="clay-input !rounded-l-none item-amount-input" placeholder="3500.00" required>
                                        </div>
                                    </div>
                                    <div class="lg:col-span-1 lg:text-right">
                                        <button type="button" class="remove-item-btn btn-danger hidden">Remove</button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                            <div id="exchangeRateWrapper">
                                <label class="wizard-label text-orange-600" for="exchangeRateField">Exchange rate (per USD)</label>
                                <input type="number" step="0.0001" name="exchange_rate" id="exchangeRateField" class="clay-input" placeholder="91.6825">
                            </div>
                            <div>
                                <label class="wizard-label" for="purpose_code">Invoice summary</label>
                                <input type="text" name="purpose_code" id="purpose_code" class="clay-input" value="Software Development Services" placeholder="Optional summary">
                            </div>
                        </div>

                        <div class="mt-6 grid gap-4 lg:grid-cols-2">
                            <div class="clay-surface p-5 sm:text-right">
                                <p class="text-sm font-semibold text-slate-500">Taxable value</p>
                                <p id="invoiceSubtotal" class="text-3xl font-extrabold text-orange-500">$0.00</p>
                            </div>
                            <div id="gstBreakdownPanel" class="clay-surface hidden p-5">
                                <p class="mb-3 text-sm font-bold text-slate-700">GST breakdown</p>
                                <div class="space-y-2 text-sm">
                                    <div class="flex justify-between"><span class="text-slate-500">CGST</span><span id="gstCgst" class="font-semibold text-slate-900">₹0.00</span></div>
                                    <div class="flex justify-between"><span class="text-slate-500">SGST</span><span id="gstSgst" class="font-semibold text-slate-900">₹0.00</span></div>
                                    <div class="flex justify-between"><span class="text-slate-500">IGST</span><span id="gstIgst" class="font-semibold text-slate-900">₹0.00</span></div>
                                    <div class="flex justify-between border-t border-slate-200 pt-2"><span class="font-bold text-slate-900">Grand total</span><span id="gstGrandTotal" class="text-lg font-extrabold text-orange-500">₹0.00</span></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Step 4: Review & Save --}}
                <div class="wizard-panel hidden" data-step-panel="4">
                    <h2 class="wizard-step-title">Review & save</h2>
                    <p class="wizard-step-subtitle">Check everything looks right, then save as draft. Send the invoice from its detail page to finalize.</p>

                    <div id="reviewSummary" class="mt-8 grid w-full gap-4 lg:grid-cols-2"></div>

                    @include('partials.invoice-layout-choice', [
                        'layouts' => $invoiceLayouts,
                        'defaultLayout' => $defaultInvoiceLayout,
                    ])

                    <div class="mt-8 w-full lg:max-w-xl">
                        <label class="wizard-label" for="bank_receipt">Bank advice / receipt (optional)</label>
                        <input type="file" name="bank_receipt" id="bank_receipt" class="clay-input file:mr-4 file:rounded-xl file:border-0 file:bg-orange-100 file:px-4 file:py-2 file:text-sm file:font-bold file:text-orange-700">
                        <p class="wizard-hint">Attach a bank receipt with this invoice.</p>
                    </div>
                </div>
            </div>

            {{-- Sticky footer --}}
            <div class="wizard-footer flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-between">
                <button type="button" id="wizardBackBtn" class="btn-wizard-back hidden w-full sm:w-auto">Back</button>
                <div class="flex w-full flex-col gap-3 sm:ml-auto sm:w-auto sm:flex-row">
                    <button type="button" id="wizardNextBtn" class="btn-cta w-full sm:w-auto">Continue</button>
                    <button type="submit" id="saveBtn" class="btn-cta-save hidden w-full sm:w-auto">Save as Draft</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
