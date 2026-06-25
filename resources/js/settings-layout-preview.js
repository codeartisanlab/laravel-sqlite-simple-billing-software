export function initSettingsLayoutPreview(form) {
    const previewUrl = form.dataset.layoutPreviewUrl;
    const previewEl = document.getElementById('settingsLayoutPreview');
    const loadingEl = document.getElementById('settingsLayoutPreviewLoading');

    if (!previewUrl || !previewEl) {
        return;
    }

    let currentLayout = form.dataset.initialLayout || 'classic';
    let requestId = 0;

    function setLoading(isLoading) {
        loadingEl?.classList.toggle('hidden', !isLoading);
    }

    function highlightSelected(layout) {
        form.querySelectorAll('[data-invoice-layout-picker] .invoice-layout-option').forEach((option) => {
            const isSelected = option.dataset.layoutValue === layout;
            option.classList.toggle('border-teal-400', isSelected);
            option.classList.toggle('bg-teal-50', isSelected);
            option.classList.toggle('ring-2', isSelected);
            option.classList.toggle('ring-teal-400/30', isSelected);
            option.classList.toggle('border-slate-200', !isSelected);
            option.classList.toggle('bg-white/60', !isSelected);
        });

        const radio = form.querySelector(`.invoice-layout-radio[value="${layout}"]`);
        if (radio) {
            radio.checked = true;
        }
    }

    function wrapPreviewHtml(html) {
        return `<div class="invoice-layout-preview-scaler">${html}</div>`;
    }

    async function loadPreview(layout, force = false) {
        if (!force && layout === currentLayout && previewEl.querySelector('.invoice-document-preview')) {
            highlightSelected(layout);
            return;
        }

        currentLayout = layout;
        highlightSelected(layout);
        const id = ++requestId;
        setLoading(true);

        try {
            const response = await fetch(`${previewUrl}?layout=${encodeURIComponent(layout)}`, {
                credentials: 'same-origin',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    Accept: 'text/html',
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
            if (id === requestId && !previewEl.querySelector('.invoice-document-preview')) {
                previewEl.innerHTML = '<p class="p-4 text-sm text-red-600">Unable to load preview.</p>';
            }
        } finally {
            if (id === requestId) {
                setLoading(false);
            }
        }
    }

    form.addEventListener('change', (event) => {
        if (event.target.classList.contains('invoice-layout-radio')) {
            loadPreview(event.target.value, true);
        }
    });

    if (!previewEl.querySelector('.invoice-document-preview')) {
        loadPreview(currentLayout, true);
    } else {
        highlightSelected(currentLayout);
    }
}
