<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Code Artisan Lab - Invoicing System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .table-v-align td { vertical-align: middle; }
        .card { border-radius: 12px; }
        .form-label { font-size: 0.9rem; }
        .line-item-row + .line-item-row { border-top: 1px solid #dee2e6; }
    </style>
</head>
<body class="bg-light">

<div class="container py-5">
    <div class="row justify-content-center mb-5">
        <div class="col-md-11">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-dark text-white p-3 d-flex justify-content-between">
                    <h5 class="mb-0">Create New Invoice</h5>
                    <small>FY 2025-26</small>
                </div>
                <div class="card-body p-4">
                    <form id="invoiceForm" enctype="multipart/form-data">
                        @csrf
                        <div class="row border-bottom mb-4 pb-3">
                            <div class="col-md-4 mb-3">
                                <label class="form-label fw-bold">Invoice Number</label>
                                <input type="text" name="invoice_no" class="form-control font-monospace border-primary" placeholder="e.g. CAL/25-26/015" required>
                                <small class="text-muted">Aap ise manually change kar sakte hain.</small>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label fw-bold">Invoice Date</label>
                                <input type="date" name="invoice_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label fw-bold">Invoice Type</label>
                                <select name="invoice_type" id="invoiceTypeField" class="form-select border-primary">
                                    <option value="tax_invoice">Tax Invoice</option>
                                    <option value="proforma_invoice">Proforma Invoice</option>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label fw-bold">Client State (For Tax)</label>
                                <select name="client_state" id="stateSelect" class="form-select border-primary">
                                    <option value="Foreign">Foreign (Export - 0% Tax)</option>
                                    <option value="Punjab">Punjab (Local - CGST+SGST)</option>
                                    <option value="Other">Other State (IGST)</option>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3 d-none" id="applyGstWrapper">
                                <label class="form-label fw-bold d-block">GST on Invoice</label>
                                <div class="form-check form-switch mt-2">
                                    <input class="form-check-input" type="checkbox" role="switch" id="applyGstField" name="apply_gst" value="1">
                                    <label class="form-check-label" for="applyGstField">Apply GST to this invoice</label>
                                </div>
                                <small class="text-muted">Client GST save ho sakta hai bina GST charge kiye bhi.</small>
                            </div>
                        </div>

                        <div class="row mb-4">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Saved Clients</label>
                                <select id="savedClientSelect" class="form-select">
                                    <option value="">Select saved client</option>
                                    @foreach($clients as $client)
                                        <option value="{{ $client->id }}">{{ $client->name }}</option>
                                    @endforeach
                                </select>
                                <small class="text-muted">Saved client choose karte hi details auto-fill ho jayengi.</small>
                            </div>
                        </div>

                        <div class="row mb-4">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Client Name (Bill To)</label>
                                <input type="text" name="client_name" id="clientNameField" class="form-control" placeholder="e.g. ALDALLAL ALJADEED FOR IT HOLDING" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Client Contact Number</label>
                                <input type="text" name="client_contact_number" id="clientContactField" class="form-control" placeholder="e.g. +966 50 123 4567">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Client Address</label>
                                <textarea name="client_address" id="addrField" class="form-control" rows="2" placeholder="Riyadh, Saudi Arabia"></textarea>
                            </div>
                            <div class="col-md-6 mb-3 d-none" id="gstinWrapper">
                                <label class="form-label fw-bold">Client GSTIN</label>
                                <input type="text" name="client_gstin" id="gstinField" class="form-control" placeholder="e.g. 03ABCDE1234F1Z5">
                                <small class="text-muted">Indian clients ke liye GST number yahan add karein.</small>
                            </div>
                        </div>

                        <div class="bg-light p-3 rounded mb-4">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div>
                                    <label class="form-label fw-bold text-primary mb-0">Line Items</label>
                                    <div class="text-muted small">Ek hi invoice mein multiple items add kar sakte hain.</div>
                                </div>
                                <button type="button" class="btn btn-outline-primary btn-sm" id="addItemBtn">Add Item</button>
                            </div>

                            <div id="lineItemsContainer">
                                <div class="row g-3 align-items-end line-item-row pb-3">
                                    <div class="col-md-7">
                                        <label class="form-label fw-bold">Description</label>
                                        <input type="text" name="items[0][description]" class="form-control" value="Software Development Services" placeholder="Item description" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label fw-bold text-primary item-amount-label">Amount (USD)</label>
                                        <div class="input-group">
                                            <span class="input-group-text item-currency-symbol">$</span>
                                            <input type="number" step="0.01" min="0.01" name="items[0][amount]" class="form-control border-primary item-amount-input" placeholder="3500.00" required>
                                        </div>
                                    </div>
                                    <div class="col-md-1 text-end">
                                        <button type="button" class="btn btn-outline-danger btn-sm remove-item-btn d-none">Remove</button>
                                    </div>
                                </div>
                            </div>

                            <div class="row g-3 align-items-end pt-3">
                                <div class="col-md-4 mb-3 mb-md-0" id="exchangeRateWrapper">
                                    <label class="form-label fw-bold text-primary">Exchange Rate (Rate per USD)</label>
                                    <input type="number" step="0.0001" name="exchange_rate" id="exchangeRateField" class="form-control border-primary" placeholder="91.6825">
                                </div>
                                <div class="col-md-4 mb-3 mb-md-0">
                                    <label class="form-label fw-bold">Invoice Summary</label>
                                    <input type="text" name="purpose_code" class="form-control" value="Software Development Services" placeholder="Optional summary for invoice">
                                </div>
                                <div class="col-md-4 text-md-end">
                                    <div class="small text-muted">Subtotal</div>
                                    <div class="fs-4 fw-bold text-primary" id="invoiceSubtotal">$0.00</div>
                                </div>
                            </div>
                        </div>

                        <div class="row mb-4">
                            <div class="col-md-12">
                                <label class="form-label fw-bold">Upload Bank Advice/Receipt (Optional)</label>
                                <input type="file" name="bank_receipt" class="form-control">
                                <small class="text-muted">Aapki Kotak wali receipt yahan attach hogi.</small>
                            </div>
                        </div>

                        <button type="submit" id="saveBtn" class="btn btn-primary w-100 py-2 fw-bold">Save Invoice Data</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-md-11">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white p-3 border-bottom d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 text-dark">Invoice History</h5>

                    <div class="d-flex gap-2">
                        <form action="{{ route('invoice.create') }}" method="GET" class="d-flex gap-2" id="filterForm">
                            <input type="month" name="month" class="form-control form-control-sm"
                                value="{{ $selectedMonth }}" onchange="this.form.submit()">

                            @if($selectedMonth)
                                <a href="{{ route('invoice.create') }}" class="btn btn-outline-secondary btn-sm">Clear</a>
                            @endif
                        </form>

                        <a href="{{ route('export.gst', ['month' => $selectedMonth]) }}" class="btn btn-success btn-sm fw-bold">
                            Download JSON
                        </a>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0 table-v-align text-center">
                        <thead class="table-light">
                            <tr>
                                <th>Inv No</th>
                                <th>Type</th>
                                <th>Client / State</th>
                                <th>Items</th>
                                <th>Base Amount</th>
                                <th>Total (Inc. Tax)</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($invoices as $inv)
                            <tr>
                                <td class="fw-bold">{{ $inv->invoice_no }}</td>
                                <td>{{ $inv->invoice_type === 'proforma_invoice' ? 'Proforma' : 'Tax' }}</td>
                                <td>{{ $inv->client_name }} <br><small class="text-muted">{{ $inv->client_state }}</small></td>
                                <td>{{ $inv->line_items->count() }}</td>
                                <td>{{ $inv->is_local ? 'Rs.' : '$' }}{{ number_format($inv->usd_amount, 2) }}</td>
                                <td>
                                    @php $tax = $inv->apply_gst ? ($inv->usd_amount * 0.18) : 0; @endphp
                                    <strong>{{ $inv->is_local ? 'Rs.' : '$' }}{{ number_format($inv->usd_amount + $tax, 2) }}</strong>
                                </td>
                                <td>
                                    <div class="btn-group">
                                        <a href="{{ route('invoice.pdf', $inv->id) }}" class="btn btn-sm btn-dark">PDF</a>
                                        @if($inv->bank_receipt)
                                            <a href="{{ asset('storage/' . $inv->bank_receipt) }}" target="_blank" class="btn btn-sm btn-info text-white">Receipt</a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    const clients = @json($clientOptions);
    const stateSelect = document.getElementById('stateSelect');
    const applyGstWrapper = document.getElementById('applyGstWrapper');
    const applyGstField = document.getElementById('applyGstField');
    const rateWrapper = document.getElementById('exchangeRateWrapper');
    const rateField = document.getElementById('exchangeRateField');
    const addrField = document.getElementById('addrField');
    const gstinWrapper = document.getElementById('gstinWrapper');
    const gstinField = document.getElementById('gstinField');
    const clientNameField = document.getElementById('clientNameField');
    const clientContactField = document.getElementById('clientContactField');
    const savedClientSelect = document.getElementById('savedClientSelect');
    const lineItemsContainer = document.getElementById('lineItemsContainer');
    const addItemBtn = document.getElementById('addItemBtn');
    const invoiceSubtotal = document.getElementById('invoiceSubtotal');

    function updateLineItemNames() {
        lineItemsContainer.querySelectorAll('.line-item-row').forEach((row, index) => {
            const descriptionInput = row.querySelector('input[type="text"]');
            const amountInput = row.querySelector('.item-amount-input');
            const removeBtn = row.querySelector('.remove-item-btn');

            descriptionInput.name = `items[${index}][description]`;
            amountInput.name = `items[${index}][amount]`;
            removeBtn.classList.toggle('d-none', lineItemsContainer.children.length === 1);
        });
    }

    function updateSubtotal() {
        const currency = stateSelect.value === 'Foreign' ? '$' : 'Rs.';
        const total = Array.from(lineItemsContainer.querySelectorAll('.item-amount-input'))
            .reduce((sum, input) => sum + (parseFloat(input.value) || 0), 0);
        const tax = applyGstField.checked && stateSelect.value !== 'Foreign' ? total * 0.18 : 0;

        invoiceSubtotal.innerText = `${currency}${(total + tax).toFixed(2)}`;
    }

    function updateAmountLabels() {
        const isForeign = stateSelect.value === 'Foreign';
        const labelText = isForeign ? 'Amount (USD)' : 'Amount (INR)';
        const symbol = isForeign ? '$' : 'Rs.';

        lineItemsContainer.querySelectorAll('.item-amount-label').forEach((label) => {
            label.innerText = labelText;
        });

        lineItemsContainer.querySelectorAll('.item-currency-symbol').forEach((item) => {
            item.innerText = symbol;
        });

        updateSubtotal();
    }

    function addLineItem(description = '', amount = '') {
        const row = document.createElement('div');
        row.className = 'row g-3 align-items-end line-item-row pt-3';
        row.innerHTML = `
            <div class="col-md-7">
                <label class="form-label fw-bold">Description</label>
                <input type="text" class="form-control" placeholder="Item description" required>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-bold text-primary item-amount-label">Amount (USD)</label>
                <div class="input-group">
                    <span class="input-group-text item-currency-symbol">$</span>
                    <input type="number" step="0.01" min="0.01" class="form-control border-primary item-amount-input" placeholder="0.00" required>
                </div>
            </div>
            <div class="col-md-1 text-end">
                <button type="button" class="btn btn-outline-danger btn-sm remove-item-btn">Remove</button>
            </div>
        `;

        row.querySelector('input[type="text"]').value = description;
        row.querySelector('.item-amount-input').value = amount;
        lineItemsContainer.appendChild(row);
        updateLineItemNames();
        updateAmountLabels();
    }

    function updateClientFields() {
        const isForeign = stateSelect.value === 'Foreign';
        const isLocal = !isForeign;

        rateWrapper.classList.toggle('d-none', !isForeign);
        rateField.required = isForeign;
        applyGstWrapper.classList.toggle('d-none', !isLocal);
        if (isForeign) {
            applyGstField.checked = false;
        }

        gstinWrapper.classList.toggle('d-none', isForeign);
        gstinField.required = false;

        if (isForeign) {
            gstinField.value = '';
            if (!addrField.value.trim()) {
                addrField.value = 'Riyadh, Saudi Arabia';
            }
        } else if (!addrField.value.trim() || addrField.value === 'Riyadh, Saudi Arabia') {
            addrField.value = 'Punjab, India';
        }

        updateAmountLabels();
    }

    function applySavedClient(clientId) {
        const client = clients[clientId];

        if (!client) {
            return;
        }

        clientNameField.value = client.name || '';
        clientContactField.value = client.contact_number || '';
        addrField.value = client.address || '';
        stateSelect.value = client.state || 'Foreign';
        gstinField.value = client.gstin || '';
        updateClientFields();
    }

    stateSelect.addEventListener('change', function() {
        updateClientFields();
    });

    applyGstField.addEventListener('change', function () {
        updateSubtotal();
    });

    savedClientSelect.addEventListener('change', function () {
        applySavedClient(this.value);
    });

    addItemBtn.addEventListener('click', function () {
        addLineItem();
    });

    lineItemsContainer.addEventListener('click', function (event) {
        if (!event.target.classList.contains('remove-item-btn')) {
            return;
        }

        event.target.closest('.line-item-row').remove();
        updateLineItemNames();
        updateSubtotal();
    });

    lineItemsContainer.addEventListener('input', function (event) {
        if (event.target.classList.contains('item-amount-input')) {
            updateSubtotal();
        }
    });

    updateLineItemNames();
    updateClientFields();
    updateSubtotal();

    document.getElementById('invoiceForm').addEventListener('submit', function(e) {
        e.preventDefault();
        const btn = document.getElementById('saveBtn');
        btn.disabled = true;
        btn.innerText = 'Processing...';

        fetch("{{ route('invoice.store') }}", {
            method: "POST",
            body: new FormData(this),
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(async (res) => {
            const data = await res.json();

            if (!res.ok) {
                throw new Error(data.message || 'Unable to save invoice.');
            }

            return data;
        })
        .then(data => {
            alert(data.message);
            location.reload();
        })
        .catch((error) => {
            alert(error.message || "Error saving invoice. Check if Invoice No is unique.");
            btn.disabled = false;
            btn.innerText = 'Save Invoice Data';
        });
    });
</script>
</body>
</html>
