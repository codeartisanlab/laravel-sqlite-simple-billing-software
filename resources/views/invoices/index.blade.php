@extends('layouts.admin')

@section('title', 'Invoices')
@section('page-title', 'Invoices')
@section('page-subtitle', 'Manage and export your billing records')

@section('content')
<div class="glass-panel overflow-hidden">
    <div class="flex flex-col gap-4 border-b border-slate-200 p-5 lg:flex-row lg:items-center lg:justify-between">
        <div>
            <h2 class="text-base font-semibold text-slate-900">Invoice History</h2>
            <p class="text-sm text-slate-500">Filter by month, status, or export GST data</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <form action="{{ route('invoices.index') }}" method="GET" class="flex flex-wrap items-center gap-2">
                <input type="search" name="search" value="{{ $search }}" placeholder="Search invoice or client…" class="glass-input !w-auto min-w-[180px] !py-2 text-xs">
                <input type="month" name="month" value="{{ $selectedMonth }}" onchange="this.form.submit()" class="glass-input !w-auto !py-2 text-xs">
                <select name="status" onchange="this.form.submit()" class="glass-select !w-auto !py-2 text-xs">
                    <option value="">All statuses</option>
                    @foreach(['draft' => 'Draft', 'sent' => 'Sent', 'paid' => 'Paid', 'voided' => 'Voided'] as $value => $label)
                        <option value="{{ $value }}" @selected($statusFilter === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <button type="submit" class="btn-secondary !py-2 text-xs">Search</button>
                @if($selectedMonth || $statusFilter || $search)
                    <a href="{{ route('invoices.index') }}" class="btn-secondary !py-2 text-xs">Clear</a>
                @endif
            </form>
            <a href="{{ route('export.gst', ['month' => $selectedMonth]) }}" class="btn-success text-xs">Export JSON</a>
            <a href="{{ route('invoices.create') }}" class="btn-primary text-xs">New Invoice</a>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Invoice No</th>
                    <th>Status</th>
                    <th>Type</th>
                    <th>Client / State</th>
                    <th>Items</th>
                    <th>Base Amount</th>
                    <th>Total (Inc. Tax)</th>
                    <th class="text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($invoices as $invoice)
                    <tr>
                        <td>
                            <a href="{{ route('invoices.show', $invoice) }}" class="font-mono font-medium text-teal-600 hover:text-teal-500">{{ $invoice->invoice_no }}</a>
                        </td>
                        <td>
                            <span class="badge {{ $invoice->status->badgeClass() }}">{{ $invoice->status->label() }}</span>
                        </td>
                        <td>
                            <span class="badge {{ $invoice->invoice_type === 'proforma_invoice' ? 'badge-proforma' : 'badge-tax' }}">
                                {{ $invoice->invoice_type === 'proforma_invoice' ? 'Proforma' : 'Tax' }}
                            </span>
                        </td>
                        <td>
                            <p class="text-slate-900">{{ $invoice->client_name }}</p>
                            <p class="text-xs text-slate-500">{{ $invoice->client_state }}</p>
                        </td>
                        <td>{{ $invoice->line_items->count() }}</td>
                        <td>{{ $invoice->is_local ? '₹' : '$' }}{{ number_format($invoice->usd_amount, 2) }}</td>
                        <td class="font-medium text-slate-900">
                            {{ $invoice->is_local ? '₹' : '$' }}{{ number_format($invoice->display_total, 2) }}
                        </td>
                        <td>
                            <div class="flex justify-end gap-2">
                                <a href="{{ route('invoices.show', $invoice) }}" class="btn-secondary !px-3 !py-1.5 text-xs">View</a>
                                @if($invoice->status->value !== 'draft')
                                    <a href="{{ route('invoice.pdf', $invoice->id) }}" class="btn-secondary !px-3 !py-1.5 text-xs">PDF</a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="py-12 text-center text-slate-500">No invoices found. Try adjusting your search or filters.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @include('partials.pagination', ['paginator' => $invoices])
</div>
@endsection
