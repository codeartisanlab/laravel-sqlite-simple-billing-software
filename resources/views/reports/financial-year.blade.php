@extends('layouts.admin')

@section('title', 'Financial Year Report')
@section('page-title', 'Financial Year Report')
@section('page-subtitle', 'FY '.$report['fy'])

@section('content')
@include('reports._filters')

<div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
    <div class="stat-card">
        <p class="text-xs uppercase text-slate-500">Invoices</p>
        <p class="mt-2 text-2xl font-semibold text-slate-900">{{ $report['totals']['invoice_count'] }}</p>
    </div>
    <div class="stat-card">
        <p class="text-xs uppercase text-slate-500">Taxable</p>
        <p class="mt-2 text-2xl font-semibold text-slate-900">₹{{ number_format($report['totals']['taxable_amount'], 2) }}</p>
    </div>
    <div class="stat-card">
        <p class="text-xs uppercase text-slate-500">Total tax</p>
        <p class="mt-2 text-2xl font-semibold text-teal-600">₹{{ number_format($report['totals']['cgst'] + $report['totals']['sgst'] + $report['totals']['igst'], 2) }}</p>
    </div>
    <div class="stat-card">
        <p class="text-xs uppercase text-slate-500">Grand total</p>
        <p class="mt-2 text-2xl font-semibold text-emerald-600">₹{{ number_format($report['totals']['grand_total'], 2) }}</p>
    </div>
</div>

<div class="grid gap-4 lg:grid-cols-2">
    <div class="glass-panel p-5">
        <h3 class="mb-3 font-semibold text-slate-900">Local (INR)</h3>
        <p class="text-sm text-slate-500">Invoices: {{ $report['local']['invoice_count'] }}</p>
        <p class="mt-2 text-xl font-bold text-slate-900">₹{{ number_format($report['local']['grand_total'], 2) }}</p>
    </div>
    <div class="glass-panel p-5">
        <h3 class="mb-3 font-semibold text-slate-900">Export (USD / INR)</h3>
        <p class="text-sm text-slate-500">Invoices: {{ $report['export']['invoice_count'] }}</p>
        <p class="mt-2 text-xl font-bold text-slate-900">${{ number_format($report['export']['usd_total'], 2) }}</p>
        <p class="text-sm text-slate-500">≈ ₹{{ number_format($report['export']['inr_total'], 2) }}</p>
    </div>
</div>
@endsection
