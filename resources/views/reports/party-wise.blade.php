@extends('layouts.admin')

@section('title', 'Party Ledger')
@section('page-title', 'Party Ledger')
@section('page-subtitle', 'Per-client billing ledger with credits, debits, and net balance')

@section('content')
@include('reports._filters')

@if($partyDetail && $partyStats && $selectedClient)
    <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
        <div class="stat-card">
            <p class="text-xs uppercase text-slate-500">Total invoices</p>
            <p class="mt-2 text-2xl font-semibold text-slate-900">{{ $partyStats['total_invoices'] }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ $partyDetail['invoice_count'] }} in selected period</p>
        </div>
        <div class="stat-card">
            <p class="text-xs uppercase text-slate-500">Sent / Paid</p>
            <p class="mt-2 text-2xl font-semibold text-slate-900">{{ $partyStats['sent_invoices'] + $partyStats['paid_invoices'] }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ $partyStats['draft_invoices'] }} draft · {{ $partyStats['voided_invoices'] }} voided</p>
        </div>
        <div class="stat-card">
            <p class="text-xs uppercase text-slate-500">Period total</p>
            <p class="mt-2 text-2xl font-semibold text-slate-900">₹{{ number_format($partyDetail['grand_total'], 2) }}</p>
        </div>
        <div class="stat-card">
            <p class="text-xs uppercase text-slate-500">Period net</p>
            <p class="mt-2 text-2xl font-semibold text-teal-600">₹{{ number_format($partyDetail['period_net_balance'], 2) }}</p>
            <p class="mt-1 text-xs text-slate-500">After credits & debits in range</p>
        </div>
        <div class="stat-card">
            <p class="text-xs uppercase text-slate-500">Overall balance</p>
            <p class="mt-2 text-2xl font-semibold text-emerald-600">₹{{ number_format($partyStats['overall_balance'], 2) }}</p>
            <p class="mt-1 text-xs text-slate-500">All active invoices − CN + DN</p>
        </div>
    </div>

    <div class="glass-panel mb-6 overflow-hidden">
        <div class="border-b border-slate-200 px-5 py-4">
            <h3 class="font-semibold text-slate-900">{{ $selectedClient->name }}</h3>
            <p class="text-sm text-slate-500">
                {{ $selectedClient->state }}
                @if($selectedClient->gstin) · GSTIN {{ $selectedClient->gstin }} @endif
            </p>
        </div>
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Invoice</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th class="text-right">Amount</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($partyInvoices ?? [] as $invoice)
                        <tr>
                            <td class="font-mono text-teal-600">{{ $invoice->invoice_no }}</td>
                            <td>{{ $invoice->invoice_date->format('d M Y') }}</td>
                            <td>
                                <span class="badge {{ $invoice->status->badgeClass() }}">{{ $invoice->status->label() }}</span>
                            </td>
                            <td class="text-right font-medium text-slate-900">
                                {{ $invoice->is_local ? '₹' : '$' }}{{ number_format($invoice->display_total, 2) }}
                            </td>
                            <td class="text-right">
                                <a href="{{ route('invoices.show', $invoice) }}" class="btn-secondary !px-3 !py-1.5 text-xs">View</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-8 text-center text-slate-500">No invoices in this period.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($partyInvoices)
            @include('partials.pagination', ['paginator' => $partyInvoices])
        @endif
    </div>

    @if($partyDetail['credit_note_records']->isNotEmpty() || $partyDetail['debit_note_records']->isNotEmpty())
        <div class="glass-panel mb-6 overflow-hidden">
            <div class="border-b border-slate-200 px-5 py-4">
                <h3 class="font-semibold text-slate-900">Adjustments in period</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Type</th>
                            <th>Note no</th>
                            <th>Date</th>
                            <th>Against invoice</th>
                            <th class="text-right">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($partyDetail['credit_note_records'] as $note)
                            <tr>
                                <td><span class="badge badge-credit">Credit</span></td>
                                <td class="font-mono text-slate-900">{{ $note->note_no }}</td>
                                <td>{{ $note->note_date->format('d M Y') }}</td>
                                <td>{{ $note->invoice->invoice_no ?? '—' }}</td>
                                <td class="text-right text-rose-600">-₹{{ number_format($note->grand_total, 2) }}</td>
                            </tr>
                        @endforeach
                        @foreach($partyDetail['debit_note_records'] as $note)
                            <tr>
                                <td><span class="badge badge-debit">Debit</span></td>
                                <td class="font-mono text-slate-900">{{ $note->note_no }}</td>
                                <td>{{ $note->note_date->format('d M Y') }}</td>
                                <td>{{ $note->invoice->invoice_no ?? '—' }}</td>
                                <td class="text-right text-emerald-600">+₹{{ number_format($note->grand_total, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endif

<div class="glass-panel overflow-hidden">
    <div class="border-b border-slate-200 px-5 py-4">
        <h3 class="font-semibold text-slate-900">{{ $clientId ? 'Summary' : 'All parties' }}</h3>
    </div>
    <table class="data-table">
        <thead>
            <tr>
                <th>Client</th>
                <th>Invoices</th>
                <th>Taxable</th>
                <th>CGST</th>
                <th>SGST</th>
                <th>IGST</th>
                <th>Grand total</th>
                <th>Credits</th>
                <th>Debits</th>
                <th>Net balance</th>
            </tr>
        </thead>
        <tbody>
            @forelse($paginatedRows as $row)
                <tr>
                    <td class="font-medium text-slate-900">
                        @if($row['client_id'])
                            <a href="{{ route('reports.party-wise', ['client_id' => $row['client_id'], 'from' => $from, 'to' => $to]) }}" class="text-teal-600 hover:text-teal-500">
                                {{ $row['client_name'] }}
                            </a>
                        @else
                            {{ $row['client_name'] }}
                        @endif
                    </td>
                    <td>{{ $row['invoice_count'] }}</td>
                    <td>₹{{ number_format($row['taxable_amount'], 2) }}</td>
                    <td>₹{{ number_format($row['cgst'], 2) }}</td>
                    <td>₹{{ number_format($row['sgst'], 2) }}</td>
                    <td>₹{{ number_format($row['igst'], 2) }}</td>
                    <td class="font-medium text-slate-900">₹{{ number_format($row['grand_total'], 2) }}</td>
                    <td class="text-rose-600">₹{{ number_format($row['credit_notes'], 2) }}</td>
                    <td class="text-emerald-600">₹{{ number_format($row['debit_notes'], 2) }}</td>
                    <td class="font-medium text-teal-600">₹{{ number_format($row['net_balance'], 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" class="py-10 text-center text-slate-500">No data for selected filters.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
    @include('partials.pagination', ['paginator' => $paginatedRows])
</div>
@endsection
