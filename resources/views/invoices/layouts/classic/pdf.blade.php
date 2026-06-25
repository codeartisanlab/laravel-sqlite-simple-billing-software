<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: 'Helvetica', 'Arial', sans-serif; font-size: 13px; color: #333; line-height: 1.5; margin: 0; padding: 0; }
        .invoice-document { font-family: 'Helvetica', 'Arial', sans-serif; font-size: 13px; color: #333; line-height: 1.5; }
        .invoice-header--classic { text-align: center; border-bottom: 2px solid #333; padding-bottom: 10px; margin-bottom: 20px; }
        .invoice-company-name { font-size: 20px; font-weight: bold; text-transform: uppercase; margin: 0; }
        .invoice-branch-name { font-size: 14px; font-weight: bold; margin-top: 2px; }
        .invoice-type-label { font-size: 16px; font-weight: bold; margin-top: 4px; }
        .invoice-logo { height: 60px; width: auto; }
        .invoice-details-row { width: 100%; margin-bottom: 20px; border-collapse: collapse; }
        .invoice-details-row td { width: 50%; vertical-align: top; }
        .invoice-items-table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        .invoice-items-table th, .invoice-items-table td { border: 1px solid #ddd; padding: 10px; text-align: left; }
        .invoice-items-table th { background-color: #f8f9fa; font-weight: bold; }
        .invoice-grand-total-row { background: #f4f4f4; }
        .text-right { text-align: right; }
        .invoice-info-box { margin-top: 20px; font-size: 11px; border: 1px solid #ddd; padding: 10px; background-color: #f9f9f9; }
        .invoice-muted { color: #555; }
        .invoice-divider { margin: 5px 0; border: 0; border-top: 1px solid #eee; }
        .invoice-payment-instructions { margin-top: 20px; font-size: 11px; color: #555; }
        .invoice-signature-block { margin-top: 50px; text-align: right; }
        .invoice-signature-inner { display: inline-block; text-align: center; }
        .invoice-signature-for { margin-bottom: 40px; }
        .invoice-signature-image { height: 70px; width: auto; }
        .invoice-signature-line { border-top: 1px solid #000; width: 200px; margin-top: 10px; }
        .invoice-signature-label { font-size: 12px; }
        .invoice-footer-disclaimer { margin-top: 20px; font-size: 10px; color: #888; text-align: center; }
    </style>
</head>
<body>
@php $forPdf = true; @endphp
<div class="invoice-document invoice-document--classic" data-invoice-layout="classic">
    @include('invoices.layouts.classic._body')
</div>
</body>
</html>
