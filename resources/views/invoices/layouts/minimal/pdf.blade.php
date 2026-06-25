<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: 'Helvetica', 'Arial', sans-serif; font-size: 12px; color: #334155; line-height: 1.6; margin: 0; padding: 0; }
        .invoice-header--minimal { margin-bottom: 28px; padding-bottom: 16px; border-bottom: 1px solid #e2e8f0; }
        .invoice-header-top { display: table; width: 100%; margin-bottom: 12px; }
        .invoice-header-top img, .invoice-header-top > div { display: table-cell; vertical-align: middle; }
        .invoice-logo { height: 48px; width: auto; padding-right: 16px; }
        .invoice-company-name { font-size: 16px; font-weight: 600; color: #0f172a; letter-spacing: 0.02em; }
        .invoice-type-label { font-size: 11px; text-transform: uppercase; letter-spacing: 0.12em; color: #64748b; margin-top: 2px; }
        .invoice-minimal-meta { font-size: 11px; color: #64748b; }
        .invoice-minimal-meta span { margin-right: 16px; }
        .invoice-company-address { font-size: 11px; color: #94a3b8; margin-top: 8px; }
        .invoice-minimal-parties { display: table; width: 100%; margin-bottom: 24px; }
        .invoice-minimal-parties > div { display: table-cell; vertical-align: top; width: 50%; }
        .invoice-section-label { font-size: 10px; text-transform: uppercase; letter-spacing: 0.1em; color: #94a3b8; margin: 0 0 4px; }
        .invoice-party-name { font-weight: 600; color: #0f172a; margin: 0 0 4px; }
        .invoice-items-table { width: 100%; border-collapse: collapse; }
        .invoice-items-table th, .invoice-items-table td { padding: 10px 4px; text-align: left; border-bottom: 1px solid #f1f5f9; }
        .invoice-items-table th { font-size: 10px; text-transform: uppercase; letter-spacing: 0.08em; color: #94a3b8; font-weight: 600; border-bottom: 1px solid #e2e8f0; }
        .invoice-grand-total-row td { border-top: 2px solid #0f172a; border-bottom: none; padding-top: 12px; }
        .text-right { text-align: right; }
        .invoice-info-box { margin-top: 24px; font-size: 11px; padding: 12px 0; border-top: 1px solid #e2e8f0; color: #475569; }
        .invoice-muted { color: #94a3b8; }
        .invoice-divider { margin: 8px 0; border: 0; border-top: 1px solid #f1f5f9; }
        .invoice-payment-instructions { margin-top: 24px; font-size: 11px; color: #64748b; padding-top: 12px; border-top: 1px solid #e2e8f0; }
        .invoice-signature-block { margin-top: 36px; text-align: right; }
        .invoice-signature-inner { display: inline-block; text-align: center; }
        .invoice-signature-for { margin-bottom: 24px; font-size: 11px; }
        .invoice-signature-image { height: 60px; width: auto; }
        .invoice-signature-line { border-top: 1px solid #cbd5e1; width: 180px; margin-top: 8px; }
        .invoice-signature-label { font-size: 10px; color: #94a3b8; }
        .invoice-footer-disclaimer { margin-top: 24px; font-size: 9px; color: #cbd5e1; text-align: center; }
    </style>
</head>
<body>
@php $forPdf = true; @endphp
<div class="invoice-document invoice-document--minimal" data-invoice-layout="minimal">
    @include('invoices.layouts.minimal._body')
</div>
</body>
</html>
