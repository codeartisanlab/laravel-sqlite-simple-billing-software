import './bootstrap';
import { initInvoiceWizard } from './invoice-wizard';

if (document.body.dataset.page === 'invoice-create') {
    initInvoiceWizard(document.getElementById('invoiceWizard'));
}
