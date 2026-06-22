@extends('layouts.admin')

@section('title', $invoice->invoice_no)
@section('page-title', $invoice->invoice_no)
@section('page-subtitle', 'Invoice details and adjustments')

@section('content')
@php
    $currency = $invoice->is_local ? '₹' : '$';
@endphp

<div class="mb-6 flex flex-wrap items-center gap-3">
    <span class="badge {{ $invoice->status->badgeClass() }}">{{ $invoice->status->label() }}</span>
    <span class="badge {{ $invoice->invoice_type === 'proforma_invoice' ? 'badge-proforma' : 'badge-tax' }}">
        {{ $invoice->invoice_type === 'proforma_invoice' ? 'Proforma' : 'Tax' }}
    </span>
    <a href="{{ route('invoices.index') }}" class="btn-secondary !py-1.5 text-xs">Back to list</a>
</div>

<div class="grid gap-6 xl:grid-cols-3">
    <div class="xl:col-span-2 space-y-6">
        <div class="glass-panel p-6">
            <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h2 class="text-lg font-semibold text-white">Invoice summary</h2>
                    <p class="text-sm text-slate-400">{{ $invoice->invoice_date->format('d M Y') }} · {{ $invoice->client_state }}</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    @if($invoice->status->value === 'draft')
                        <a href="{{ route('invoices.edit', $invoice) }}" class="btn-secondary text-xs">Edit</a>
                        <form action="{{ route('invoices.send', $invoice) }}" method="POST">
                            @csrf
                            <button type="submit" class="btn-primary text-xs">Send invoice</button>
                        </form>
                        <form action="{{ route('invoices.void', $invoice) }}" method="POST" onsubmit="return confirm('Void this draft invoice?')">
                            @csrf
                            <button type="submit" class="btn-danger">Void</button>
                        </form>
                    @elseif($invoice->status->value === 'sent')
                        <form action="{{ route('invoices.mark-paid', $invoice) }}" method="POST">
                            @csrf
                            <button type="submit" class="btn-success text-xs">Mark paid</button>
                        </form>
                        <a href="{{ route('credit-notes.create', $invoice) }}" class="btn-secondary text-xs">Issue credit note</a>
                        <a href="{{ route('debit-notes.create', $invoice) }}" class="btn-secondary text-xs">Issue debit note</a>
                        <a href="{{ route('invoice.pdf', $invoice->id) }}" class="btn-secondary text-xs">PDF</a>
                    @elseif($invoice->status->value === 'paid')
                        <a href="{{ route('credit-notes.create', $invoice) }}" class="btn-secondary text-xs">Issue credit note</a>
                        <a href="{{ route('debit-notes.create', $invoice) }}" class="btn-secondary text-xs">Issue debit note</a>
                        <a href="{{ route('invoice.pdf', $invoice->id) }}" class="btn-secondary text-xs">PDF</a>
                    @elseif($invoice->status->value === 'voided')
                        <span class="text-xs text-slate-500">Fully reversed or voided</span>
                    @endif
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <p class="text-xs uppercase tracking-wide text-slate-500">Bill to</p>
                    <p class="font-medium text-white">{{ $invoice->client_name }}</p>
                    @if($invoice->client_contact_number)
                        <p class="text-sm text-slate-400">{{ $invoice->client_contact_number }}</p>
                    @endif
                    <p class="mt-1 text-sm text-slate-400">{!! nl2br(e($invoice->client_address ?? '')) !!}</p>
                </div>
                <div>
                    <p class="text-xs uppercase tracking-wide text-slate-500">Amounts</p>
                    <p class="text-sm text-slate-300">Taxable: {{ $currency }}{{ number_format($tax['taxable_amount'], 2) }}</p>
                    @if($invoice->apply_gst)
                        @if($invoice->tax_type === 'CGST_SGST')
                            <p class="text-sm text-slate-300">CGST: ₹{{ number_format($tax['cgst'], 2) }} · SGST: ₹{{ number_format($tax['sgst'], 2) }}</p>
                        @elseif($invoice->tax_type === 'IGST')
                            <p class="text-sm text-slate-300">IGST: ₹{{ number_format($tax['igst'], 2) }}</p>
                        @endif
                    @endif
                    <p class="mt-2 text-xl font-bold text-white">Total: {{ $currency }}{{ number_format($tax['grand_total'], 2) }}</p>
                    @if($invoice->creditedTotal() > 0 || $invoice->debitedTotal() > 0)
                        <p class="mt-1 text-sm text-amber-300">Credited: {{ $currency }}{{ number_format($invoice->creditedTotal(), 2) }} · Debited: {{ $currency }}{{ number_format($invoice->debitedTotal(), 2) }}</p>
                        <p class="text-sm text-emerald-300">Remaining: {{ $currency }}{{ number_format($invoice->remainingCreditable(), 2) }}</p>
                    @endif
                </div>
            </div>
        </div>

        <div class="glass-panel overflow-hidden">
            <div class="border-b border-white/10 px-5 py-4">
                <h3 class="font-semibold text-white">Line items</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Description</th>
                            <th class="text-right">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($invoice->line_items as $item)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>{{ $item->description }}</td>
                                <td class="text-right font-medium text-white">{{ $currency }}{{ number_format($item->amount, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        @if($invoice->creditNotes->isNotEmpty() || $invoice->debitNotes->isNotEmpty())
        <div class="glass-panel overflow-hidden">
            <div class="border-b border-white/10 px-5 py-4">
                <h3 class="font-semibold text-white">Adjustments</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Type</th>
                            <th>Note no</th>
                            <th>Date</th>
                            <th>Reason</th>
                            <th class="text-right">Amount</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($invoice->creditNotes as $note)
                            <tr>
                                <td><span class="badge badge-credit">Credit</span></td>
                                <td class="font-mono text-white">{{ $note->note_no }}</td>
                                <td>{{ $note->note_date->format('d M Y') }}</td>
                                <td>{{ $note->reason }}</td>
                                <td class="text-right text-rose-300">-{{ $currency }}{{ number_format($note->grand_total, 2) }}</td>
                                <td class="text-right">
                                    <a href="{{ route('credit-notes.pdf', $note) }}" class="btn-secondary !px-3 !py-1.5 text-xs">PDF</a>
                                </td>
                            </tr>
                        @endforeach
                        @foreach($invoice->debitNotes as $note)
                            <tr>
                                <td><span class="badge badge-debit">Debit</span></td>
                                <td class="font-mono text-white">{{ $note->note_no }}</td>
                                <td>{{ $note->note_date->format('d M Y') }}</td>
                                <td>{{ $note->reason }}</td>
                                <td class="text-right text-emerald-300">+{{ $currency }}{{ number_format($note->grand_total, 2) }}</td>
                                <td class="text-right">
                                    <a href="{{ route('debit-notes.pdf', $note) }}" class="btn-secondary !px-3 !py-1.5 text-xs">PDF</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif
    </div>

    <div class="space-y-6">
        <div class="glass-panel p-5">
            <h3 class="mb-4 font-semibold text-white">Client balance</h3>
            <p class="text-3xl font-bold text-sky-300">₹{{ number_format($clientBalance, 2) }}</p>
            <p class="mt-2 text-xs text-slate-500">Active invoices − credit notes + debit notes</p>
        </div>

        @if($invoice->bank_receipt)
        <div class="glass-panel p-5">
            <h3 class="mb-3 font-semibold text-white">Bank receipt</h3>
            <a href="{{ asset('storage/'.$invoice->bank_receipt) }}" target="_blank" class="btn-secondary text-xs">View receipt</a>
        </div>
        @endif

        <div class="glass-panel p-5 text-sm text-slate-400">
            <p class="font-medium text-slate-300">Audit trail</p>
            <p class="mt-2">Finalized invoices cannot be edited. Use credit or debit notes to adjust amounts while preserving the original record.</p>
        </div>
    </div>
</div>
@endsection
