import './bootstrap';
import { initInvoiceWizard } from './invoice-wizard';
import { initSettingsLayoutPreview } from './settings-layout-preview';
import { initInvoiceLayoutChoice } from './invoice-layout-choice';

if (document.body.dataset.page === 'invoice-create') {
    initInvoiceWizard(document.getElementById('invoiceWizard'));
}

if (document.body.dataset.page === 'invoice-edit') {
    const editForm = document.getElementById('invoiceEditForm');
    const layoutChoice = editForm?.querySelector('[data-invoice-layout-choice]');

    if (editForm && layoutChoice) {
        initInvoiceLayoutChoice(layoutChoice, {
            previewUrl: editForm.dataset.previewUrl,
            defaultLayout: editForm.dataset.defaultInvoiceLayout,
            getForm: () => editForm,
        });
    }
}

const settingsForm = document.getElementById('settingsForm');
if (settingsForm) {
    initSettingsLayoutPreview(settingsForm);
}
