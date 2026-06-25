@extends('layouts.admin')

@section('title', 'Dashboard')
@section('page-title', 'Dashboard')
@section('page-subtitle', 'Overview of your billing activity')

@section('content')
<div class="mb-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <div class="stat-card">
        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Total Invoices</p>
        <p class="mt-2 text-3xl font-semibold text-slate-900">{{ number_format($stats['total_invoices']) }}</p>
    </div>
    <div class="stat-card">
        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Clients</p>
        <p class="mt-2 text-3xl font-semibold text-slate-900">{{ number_format($stats['total_clients']) }}</p>
    </div>
    <div class="stat-card">
        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Export Revenue (USD)</p>
        <p class="mt-2 text-3xl font-semibold text-teal-600">${{ number_format($stats['total_revenue_usd'], 2) }}</p>
    </div>
    <div class="stat-card">
        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Local Revenue (INR)</p>
        <p class="mt-2 text-3xl font-semibold text-emerald-600">₹{{ number_format($stats['total_revenue_inr'], 2) }}</p>
    </div>
</div>

<div class="glass-panel overflow-hidden">
    <div class="flex flex-col gap-4 border-b border-slate-200 p-5 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-base font-semibold text-slate-900">Recent Invoices</h2>
            <p class="text-sm text-slate-500">Latest billing records</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <form action="{{ route('dashboard') }}" method="GET" class="flex flex-wrap items-center gap-2">
                <input type="search" name="search" value="{{ $search }}" placeholder="Search invoice or client…" class="glass-input !w-auto min-w-[180px] !py-2 text-xs">
                <button type="submit" class="btn-secondary !py-2 text-xs">Search</button>
                @if($search)
                    <a href="{{ route('dashboard') }}" class="btn-secondary !py-2 text-xs">Clear</a>
                @endif
            </form>
            <a href="{{ route('invoices.create') }}" class="btn-primary">New Invoice</a>
            <a href="{{ route('invoices.index') }}" class="btn-secondary">View All</a>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Invoice</th>
                    <th>Client</th>
                    <th>Date</th>
                    <th>Amount</th>
                    <th class="text-right">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($invoices as $invoice)
                    <tr>
                        <td>
                            <span class="font-mono text-sm font-medium text-slate-900">{{ $invoice->invoice_no }}</span>
                            <div class="mt-1">
                                <span class="badge {{ $invoice->invoice_type === 'proforma_invoice' ? 'badge-proforma' : 'badge-tax' }}">
                                    {{ $invoice->invoice_type === 'proforma_invoice' ? 'Proforma' : 'Tax' }}
                                </span>
                            </div>
                        </td>
                        <td>
                            <p class="text-slate-900">{{ $invoice->client_name }}</p>
                            <p class="text-xs text-slate-500">{{ $invoice->client_state }}</p>
                        </td>
                        <td>{{ \Carbon\Carbon::parse($invoice->invoice_date)->format('d M Y') }}</td>
                        <td class="font-medium text-slate-900">
                            {{ $invoice->is_local ? '₹' : '$' }}{{ number_format($invoice->display_total, 2) }}
                        </td>
                        <td class="text-right">
                            <a href="{{ route('invoice.pdf', $invoice->id) }}" class="btn-secondary text-xs">PDF</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="py-12 text-center text-slate-500">No invoices yet. Create your first invoice or adjust your search.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @include('partials.pagination', ['paginator' => $invoices])
</div>
@endsection
