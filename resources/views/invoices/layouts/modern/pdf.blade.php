<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: 'Helvetica', 'Arial', sans-serif; font-size: 13px; color: #1e293b; line-height: 1.5; margin: 0; padding: 0; }
        .invoice-accent-bar { height: 4px; background: #0d9488; margin-bottom: 24px; }
        .invoice-header--modern { display: table; width: 100%; margin-bottom: 24px; }
        .invoice-header-left, .invoice-header-right { display: table-cell; vertical-align: top; width: 50%; }
        .invoice-company-name { font-size: 18px; font-weight: bold; text-transform: uppercase; color: #0f172a; }
        .invoice-branch-name { font-size: 13px; font-weight: 600; margin-top: 2px; color: #475569; }
        .invoice-type-label { font-size: 20px; font-weight: bold; color: #0d9488; margin-bottom: 8px; }
        .invoice-logo { height: 56px; width: auto; margin-bottom: 8px; }
        .invoice-company-meta, .invoice-company-address { font-size: 12px; color: #64748b; margin-top: 4px; }
        .invoice-bill-to-modern { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 14px; margin-bottom: 20px; }
        .invoice-items-table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        .invoice-items-table th, .invoice-items-table td { border: 1px solid #e2e8f0; padding: 10px; text-align: left; }
        .invoice-items-table th { background-color: #f0fdfa; color: #0f766e; font-weight: bold; }
        .invoice-items-table tbody tr:nth-child(even) { background: #f8fafc; }
        .invoice-grand-total-row { background: #ccfbf1 !important; }
        .text-right { text-align: right; }
        .invoice-info-box { margin-top: 20px; font-size: 11px; border: 1px solid #99f6e4; padding: 10px; background-color: #f0fdfa; border-radius: 6px; }
        .invoice-muted { color: #64748b; }
        .invoice-divider { margin: 5px 0; border: 0; border-top: 1px solid #e2e8f0; }
        .invoice-payment-instructions { margin-top: 20px; font-size: 11px; color: #475569; background: #f8fafc; padding: 12px; border-radius: 6px; }
        .invoice-signature-block { margin-top: 40px; text-align: right; }
        .invoice-signature-inner { display: inline-block; text-align: center; }
        .invoice-signature-for { margin-bottom: 30px; }
        .invoice-signature-image { height: 70px; width: auto; }
        .invoice-signature-line { border-top: 1px solid #0d9488; width: 200px; margin-top: 10px; }
        .invoice-signature-label { font-size: 12px; color: #64748b; }
        .invoice-footer-disclaimer { margin-top: 20px; font-size: 10px; color: #94a3b8; text-align: center; }
    </style>
</head>
<body>
@php $forPdf = true; @endphp
<div class="invoice-document invoice-document--modern" data-invoice-layout="modern">
    @include('invoices.layouts.modern._body')
</div>
</body>
</html>
