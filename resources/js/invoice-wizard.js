import { initInvoiceLayoutChoice } from './invoice-layout-choice';

const TOTAL_STEPS = 4;

export function initInvoiceWizard(root) {
    if (!root) {
        return;
    }

    const clients = JSON.parse(root.dataset.clients || '{}');
    const storeUrl = root.dataset.storeUrl;
    const updateUrl = root.dataset.updateUrl || '';
    const httpMethod = updateUrl ? 'PUT' : 'POST';
    const submitUrl = updateUrl || storeUrl;
    const redirectUrl = root.dataset.redirectUrl;

    const form = root.querySelector('#invoiceForm');
    const panels = root.querySelectorAll('[data-step-panel]');
    const stepPills = root.querySelectorAll('[data-step-pill]');
    const progressFill = root.querySelector('#wizardProgressFill');
    const backBtn = root.querySelector('#wizardBackBtn');
    const nextBtn = root.querySelector('#wizardNextBtn');
    const saveBtn = root.querySelector('#saveBtn');
    const banner = root.querySelector('#wizardBanner');

    const stateSelect = root.querySelector('#stateSelect');
    const applyGstWrapper = root.querySelector('#applyGstWrapper');
    const applyGstField = root.querySelector('#applyGstField');
    const rateWrapper = root.querySelector('#exchangeRateWrapper');
    const rateField = root.querySelector('#exchangeRateField');
    const addrField = root.querySelector('#addrField');
    const gstinWrapper = root.querySelector('#gstinWrapper');
    const gstinField = root.querySelector('#gstinField');
    const clientNameField = root.querySelector('#clientNameField');
    const clientContactField = root.querySelector('#clientContactField');
    const savedClientSelect = root.querySelector('#savedClientSelect');
    const lineItemsContainer = root.querySelector('#lineItemsContainer');
    const addItemBtn = root.querySelector('#addItemBtn');
    const invoiceSubtotal = root.querySelector('#invoiceSubtotal');
    const gstBreakdownPanel = root.querySelector('#gstBreakdownPanel');
    const gstCgst = root.querySelector('#gstCgst');
    const gstSgst = root.querySelector('#gstSgst');
    const gstIgst = root.querySelector('#gstIgst');
    const gstGrandTotal = root.querySelector('#gstGrandTotal');
    const defaultGstRate = parseFloat(root.dataset.defaultGstRate || '18');
    const reviewSummary = root.querySelector('#reviewSummary');
    const previewUrl = root.dataset.previewUrl;
    const defaultInvoiceLayout = root.dataset.defaultInvoiceLayout || 'classic';
    const layoutChoiceRoot = root.querySelector('[data-invoice-layout-choice]');

    let layoutChoice = null;

    if (layoutChoiceRoot && previewUrl) {
        layoutChoice = initInvoiceLayoutChoice(layoutChoiceRoot, {
            previewUrl,
            defaultLayout: defaultInvoiceLayout,
            getForm: () => form,
        });
    }

    let currentStep = 1;

    function showBanner(message, type = 'error') {
        banner.className = type === 'error' ? 'wizard-banner-error px-6 sm:px-8' : 'wizard-banner-success px-6 sm:px-8';
        banner.textContent = message;
        banner.classList.remove('hidden');
        banner.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    function hideBanner() {
        banner.classList.add('hidden');
        banner.textContent = '';
    }

    function updateLineItemNames() {
        lineItemsContainer.querySelectorAll('.line-item-row').forEach((row, index) => {
            const descriptionInput = row.querySelector('input[type="text"]');
            const amountInput = row.querySelector('.item-amount-input');
            const removeBtn = row.querySelector('.remove-item-btn');

            descriptionInput.name = `items[${index}][description]`;
            amountInput.name = `items[${index}][amount]`;
            removeBtn.classList.toggle('hidden', lineItemsContainer.children.length === 1);
        });
    }

    function calculateGst(taxableAmount) {
        const isLocal = stateSelect.value !== 'Foreign';
        const applyGst = applyGstField.checked && isLocal;
        let cgst = 0;
        let sgst = 0;
        let igst = 0;
        let taxType = 'NONE';

        if (applyGst) {
            if (stateSelect.value === 'Punjab') {
                taxType = 'CGST_SGST';
                const halfRate = defaultGstRate / 2;
                cgst = Math.round(taxableAmount * (halfRate / 100) * 100) / 100;
                sgst = Math.round(taxableAmount * (halfRate / 100) * 100) / 100;
            } else {
                taxType = 'IGST';
                igst = Math.round(taxableAmount * (defaultGstRate / 100) * 100) / 100;
            }
        }

        const totalTax = cgst + sgst + igst;

        return {
            taxType,
            cgst,
            sgst,
            igst,
            totalTax,
            grandTotal: Math.round((taxableAmount + totalTax) * 100) / 100,
        };
    }

    function updateSubtotal() {
        const currency = stateSelect.value === 'Foreign' ? '$' : '₹';
        const taxable = Array.from(lineItemsContainer.querySelectorAll('.item-amount-input'))
            .reduce((sum, input) => sum + (parseFloat(input.value) || 0), 0);
        const tax = calculateGst(taxable);

        invoiceSubtotal.textContent = `${currency}${taxable.toFixed(2)}`;

        if (stateSelect.value !== 'Foreign' && applyGstField.checked) {
            gstBreakdownPanel.classList.remove('hidden');
            gstCgst.textContent = `₹${tax.cgst.toFixed(2)}`;
            gstSgst.textContent = `₹${tax.sgst.toFixed(2)}`;
            gstIgst.textContent = `₹${tax.igst.toFixed(2)}`;
            gstGrandTotal.textContent = `₹${tax.grandTotal.toFixed(2)}`;
        } else {
            gstBreakdownPanel.classList.add('hidden');
        }
    }

    function updateAmountLabels() {
        const isForeign = stateSelect.value === 'Foreign';
        const labelText = isForeign ? 'Amount (USD)' : 'Amount (INR)';
        const symbol = isForeign ? '$' : '₹';

        lineItemsContainer.querySelectorAll('.item-amount-label').forEach((label) => {
            label.textContent = labelText;
        });

        lineItemsContainer.querySelectorAll('.item-currency-symbol').forEach((item) => {
            item.textContent = symbol;
        });

        updateSubtotal();
    }

    function addLineItem(description = '', amount = '') {
        const row = document.createElement('div');
        row.className = 'line-item-row clay-surface p-4';
        row.innerHTML = `
            <div class="grid gap-4 lg:grid-cols-12 lg:items-end">
                <div class="lg:col-span-7">
                    <label class="wizard-label">Description</label>
                    <input type="text" class="clay-input" placeholder="Item description" required>
                </div>
                <div class="lg:col-span-4">
                    <label class="wizard-label item-amount-label text-orange-600">Amount (USD)</label>
                    <div class="flex">
                        <span class="item-currency-symbol flex items-center rounded-l-2xl border border-r-0 border-slate-200 bg-slate-50 px-3 text-sm font-bold text-slate-500">$</span>
                        <input type="number" step="0.01" min="0.01" class="clay-input !rounded-l-none item-amount-input" placeholder="0.00" required>
                    </div>
                </div>
                <div class="lg:col-span-1 lg:text-right">
                    <button type="button" class="remove-item-btn btn-danger">Remove</button>
                </div>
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

        rateWrapper.classList.toggle('hidden', !isForeign);
        rateField.required = isForeign;
        applyGstWrapper.classList.toggle('hidden', !isLocal);

        if (isForeign) {
            applyGstField.checked = false;
        }

        gstinWrapper.classList.toggle('hidden', isForeign);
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

    function getVisibleFields(step) {
        const panel = root.querySelector(`[data-step-panel="${step}"]`);
        return Array.from(panel.querySelectorAll('input, select, textarea')).filter((field) => {
            if (field.type === 'file' && step !== 4) {
                return false;
            }

            if (field.disabled) {
                return false;
            }

            let el = field.parentElement;
            while (el && el !== panel) {
                if (el.classList?.contains('hidden')) {
                    return false;
                }
                el = el.parentElement;
            }

            return true;
        });
    }

    function validateStep(step) {
        hideBanner();

        if (step === 3) {
            const rows = lineItemsContainer.querySelectorAll('.line-item-row');
            let hasValidItem = false;

            for (const row of rows) {
                const desc = row.querySelector('input[type="text"]');
                const amount = row.querySelector('.item-amount-input');

                if (desc.value.trim() && parseFloat(amount.value) > 0) {
                    hasValidItem = true;
                }
            }

            if (!hasValidItem) {
                showBanner('Please add at least one item with a description and amount.');
                return false;
            }

            if (stateSelect.value === 'Foreign' && !rateField.value) {
                showBanner('Exchange rate is required for foreign invoices.');
                rateField.focus();
                return false;
            }
        }

        const fields = getVisibleFields(step);

        for (const field of fields) {
            if (!field.reportValidity()) {
                return false;
            }
        }

        return true;
    }

    function buildReviewSummary() {
        const invoiceType = root.querySelector('#invoiceTypeField');
        const invoiceTypeLabel = invoiceType.options[invoiceType.selectedIndex].text;
        const items = Array.from(lineItemsContainer.querySelectorAll('.line-item-row')).map((row) => ({
            description: row.querySelector('input[type="text"]').value,
            amount: row.querySelector('.item-amount-input').value,
        }));

        const currency = stateSelect.value === 'Foreign' ? '$' : '₹';
        const subtotal = items.reduce((sum, item) => sum + (parseFloat(item.amount) || 0), 0);
        const tax = calculateGst(subtotal);
        const total = stateSelect.value === 'Foreign' ? subtotal : tax.grandTotal;

        const taxLines = tax.totalTax > 0
            ? `<div class="mt-3 space-y-1 text-sm">
                ${tax.cgst > 0 ? `<div class="flex justify-between"><span class="text-slate-500">CGST</span><span>₹${tax.cgst.toFixed(2)}</span></div>` : ''}
                ${tax.sgst > 0 ? `<div class="flex justify-between"><span class="text-slate-500">SGST</span><span>₹${tax.sgst.toFixed(2)}</span></div>` : ''}
                ${tax.igst > 0 ? `<div class="flex justify-between"><span class="text-slate-500">IGST</span><span>₹${tax.igst.toFixed(2)}</span></div>` : ''}
               </div>`
            : '';

        const itemsHtml = items.map((item) => `
            <div class="flex justify-between gap-4 border-b border-slate-100 py-2 last:border-0">
                <span class="text-slate-600">${escapeHtml(item.description)}</span>
                <span class="font-semibold text-slate-900">${currency}${parseFloat(item.amount || 0).toFixed(2)}</span>
            </div>
        `).join('');

        reviewSummary.innerHTML = `
            <div class="review-card">
                <p class="text-xs font-bold uppercase tracking-wide text-slate-500">Invoice</p>
                <p class="mt-1 font-mono text-lg font-bold text-slate-900">${escapeHtml(root.querySelector('#invoice_no').value)}</p>
                <p class="text-sm text-slate-500">${escapeHtml(root.querySelector('#invoice_date').value)} · ${escapeHtml(invoiceTypeLabel)}</p>
            </div>
            <div class="review-card">
                <p class="text-xs font-bold uppercase tracking-wide text-slate-500">Client</p>
                <p class="mt-1 text-lg font-bold text-slate-900">${escapeHtml(clientNameField.value)}</p>
                <p class="text-sm text-slate-500">${escapeHtml(addrField.value || '—')}</p>
                <p class="text-sm text-slate-500">${escapeHtml(stateSelect.options[stateSelect.selectedIndex].text)}</p>
            </div>
            <div class="review-card lg:col-span-2">
                <p class="mb-3 text-xs font-bold uppercase tracking-wide text-slate-500">Line items</p>
                ${itemsHtml}
                ${taxLines}
                <div class="mt-4 flex justify-between border-t border-slate-200 pt-3">
                    <span class="font-bold text-slate-900">Total</span>
                    <span class="text-xl font-extrabold text-orange-500">${currency}${total.toFixed(2)}</span>
                </div>
            </div>
        `;
    }

    function escapeHtml(value) {
        const div = document.createElement('div');
        div.textContent = value;
        return div.innerHTML;
    }

    function updateWizardUI() {
        panels.forEach((panel) => {
            const step = parseInt(panel.dataset.stepPanel, 10);
            panel.classList.toggle('hidden', step !== currentStep);
        });

        stepPills.forEach((pill) => {
            const step = parseInt(pill.dataset.stepPill, 10);
            pill.classList.toggle('wizard-step-active', step === currentStep);
            pill.classList.toggle('wizard-step-done', step < currentStep);
        });

        progressFill.style.width = `${(currentStep / TOTAL_STEPS) * 100}%`;

        backBtn.classList.toggle('hidden', currentStep === 1);
        nextBtn.classList.toggle('hidden', currentStep === TOTAL_STEPS);
        saveBtn.classList.toggle('hidden', currentStep !== TOTAL_STEPS);

        if (currentStep === TOTAL_STEPS) {
            buildReviewSummary();
            layoutChoice?.loadPreview();
        }
    }

    function goToStep(step) {
        currentStep = step;
        hideBanner();
        updateWizardUI();
        root.querySelector(`[data-step-panel="${step}"]`)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    backBtn.addEventListener('click', () => {
        if (currentStep > 1) {
            goToStep(currentStep - 1);
        }
    });

    nextBtn.addEventListener('click', () => {
        if (!validateStep(currentStep)) {
            return;
        }

        if (currentStep < TOTAL_STEPS) {
            goToStep(currentStep + 1);
        }
    });

    stateSelect.addEventListener('change', updateClientFields);
    applyGstField.addEventListener('change', updateSubtotal);
    savedClientSelect.addEventListener('change', function () {
        applySavedClient(this.value);
    });
    addItemBtn.addEventListener('click', () => addLineItem());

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

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        hideBanner();

        if (!validateStep(1) || !validateStep(2) || !validateStep(3)) {
            showBanner('Please complete all required fields before saving.');
            return;
        }

        saveBtn.disabled = true;
        saveBtn.textContent = 'Saving...';

        const formData = new FormData(form);
        if (httpMethod === 'PUT') {
            formData.append('_method', 'PUT');
        }

        fetch(submitUrl, {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
            },
        })
            .then(async (res) => {
                let data;

                try {
                    data = await res.json();
                } catch {
                    throw new Error('Unable to save invoice.');
                }

                if (!res.ok) {
                    const firstError = data.errors
                        ? Object.values(data.errors).flat()[0]
                        : null;
                    throw new Error(firstError || data.message || 'Unable to save invoice.');
                }

                return data;
            })
            .then((data) => {
                showBanner(data.message, 'success');
                setTimeout(() => {
                    window.location.href = data.redirect_url || redirectUrl;
                }, 800);
            })
            .catch((error) => {
                showBanner(error.message || 'Error saving invoice. Check if the invoice number is unique.');
                saveBtn.disabled = false;
                saveBtn.textContent = updateUrl ? 'Update draft' : 'Save as Draft';
            });
    });

    updateLineItemNames();
    updateClientFields();
    updateSubtotal();
    updateWizardUI();
}
