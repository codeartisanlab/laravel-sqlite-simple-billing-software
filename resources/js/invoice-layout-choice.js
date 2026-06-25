export function initInvoiceLayoutChoice(root, options = {}) {
    const previewUrl = options.previewUrl;
    const previewEl = root.querySelector('#wizardLayoutPreview') || root.querySelector('[data-layout-preview-content]');
    const loadingEl = root.querySelector('#wizardLayoutPreviewLoading') || root.querySelector('[data-layout-preview-loading]');
    const customPanel = root.querySelector('[data-custom-layout-panel]');
    const defaultLayout = options.defaultLayout || 'classic';

    if (!previewUrl || !previewEl) {
        return { getSelectedLayout: () => defaultLayout };
    }

    let debounceTimer = null;
    let requestId = 0;

    function setLoading(isLoading) {
        loadingEl?.classList.toggle('hidden', !isLoading);
    }

    function usesCompanyDefault() {
        const selected = root.querySelector('.use-company-layout-radio:checked');
        return selected ? selected.value === '1' : true;
    }

    function getSelectedLayout() {
        if (usesCompanyDefault()) {
            return defaultLayout;
        }

        const checked = root.querySelector('.invoice-layout-radio:checked');
        return checked?.value || defaultLayout;
    }

    function highlightSelected(layout) {
        root.querySelectorAll('[data-invoice-layout-picker] .invoice-layout-option').forEach((option) => {
            const isSelected = option.dataset.layoutValue === layout;
            option.classList.toggle('border-teal-400', isSelected);
            option.classList.toggle('bg-teal-50', isSelected);
            option.classList.toggle('ring-2', isSelected);
            option.classList.toggle('ring-teal-400/30', isSelected);
            option.classList.toggle('border-slate-200', !isSelected);
            option.classList.toggle('bg-white/60', !isSelected);
        });
    }

    function buildPreviewFormData() {
        const form = options.getForm?.() || root.closest('form');
        if (!form) {
            return new FormData();
        }

        const formData = new FormData(form);
        formData.set('layout', getSelectedLayout());

        return formData;
    }

    function wrapPreviewHtml(html) {
        return `<div class="invoice-layout-preview-scaler">${html}</div>`;
    }

    async function loadPreview() {
        const layout = getSelectedLayout();
        highlightSelected(layout);

        const id = ++requestId;
        setLoading(true);

        try {
            const response = await fetch(previewUrl, {
                method: 'POST',
                credentials: 'same-origin',
                body: buildPreviewFormData(),
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    Accept: 'text/html',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                },
            });

            if (!response.ok) {
                throw new Error('Preview failed');
            }

            const html = await response.text();

            if (id === requestId) {
                previewEl.innerHTML = wrapPreviewHtml(html);
            }
        } catch {
            if (id === requestId) {
                previewEl.innerHTML = '<p class="p-4 text-sm text-red-600">Unable to load preview.</p>';
            }
        } finally {
            if (id === requestId) {
                setLoading(false);
            }
        }
    }

    function schedulePreview() {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(loadPreview, 300);
    }

    function toggleCustomPanel() {
        customPanel?.classList.toggle('hidden', usesCompanyDefault());
        schedulePreview();
    }

    root.addEventListener('change', (event) => {
        if (event.target.classList.contains('use-company-layout-radio')) {
            toggleCustomPanel();
            return;
        }

        if (event.target.classList.contains('invoice-layout-radio')) {
            schedulePreview();
        }
    });

    const form = options.getForm?.() || root.closest('form');
    form?.addEventListener('input', schedulePreview);
    form?.addEventListener('change', (event) => {
        if (!event.target.classList.contains('use-company-layout-radio')
            && !event.target.classList.contains('invoice-layout-radio')) {
            schedulePreview();
        }
    });

    toggleCustomPanel();

    return { getSelectedLayout, loadPreview, usesCompanyDefault };
}
