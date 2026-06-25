@php
    extract(\App\Support\InvoiceDocumentPresenter::context($invoice, $company, $tax, $forPdf ?? false));
@endphp
