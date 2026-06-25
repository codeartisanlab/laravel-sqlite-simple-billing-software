@extends('layouts.admin')

@section('title', $invoice->invoice_no)
@section('page-title', $invoice->invoice_no)
@section('page-subtitle', $activeLayout->label().' layout preview')

@section('content')
@php
    $currency = $invoice->is_local ? '₹' : '$';
@endphp

<div class="invoice-show-page mb-6 flex flex-wrap items-center gap-3">
    <span class="badge {{ $invoice->status->badgeClass() }}">{{ $invoice->status->label() }}</span>
    <span class="badge {{ $invoice->invoice_type === 'proforma_invoice' ? 'badge-proforma' : 'badge-tax' }}">
        {{ $invoice->invoice_type === 'proforma_invoice' ? 'Proforma' : 'Tax' }}
    </span>
    <span class="badge badge-tax">{{ $activeLayout->label() }}</span>
    <a href="{{ route('invoices.index') }}" class="btn-secondary !py-1.5 text-xs">Back to list</a>
    <button type="button" onclick="window.print()" class="btn-secondary !py-1.5 text-xs">Print</button>
    @if($invoice->status->value !== 'draft')
        <a href="{{ route('invoice.pdf', $invoice->id) }}" class="btn-secondary !py-1.5 text-xs">Download PDF</a>
    @endif
</div>

<div class="invoice-show-page mb-6 flex flex-wrap gap-2">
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
    @elseif($invoice->status->value === 'paid')
        <a href="{{ route('credit-notes.create', $invoice) }}" class="btn-secondary text-xs">Issue credit note</a>
        <a href="{{ route('debit-notes.create', $invoice) }}" class="btn-secondary text-xs">Issue debit note</a>
    @elseif($invoice->status->value === 'voided')
        <span class="text-xs text-slate-500">Fully reversed or voided</span>
    @endif
</div>

<div class="grid gap-6 xl:grid-cols-3">
    <div class="xl:col-span-2 space-y-4">
        <div class="glass-panel p-4">
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">Layout</span>
                @foreach($invoiceLayouts as $layout)
                    <a
                        href="{{ route('invoices.show', ['invoice' => $invoice, 'layout' => $layout->value]) }}"
                        class="rounded-full px-3 py-1 text-xs font-medium transition {{ $activeLayout === $layout ? 'bg-teal-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}"
                    >
                        {{ $layout->label() }}
                    </a>
                @endforeach
            </div>
            @if($invoice->status->value === 'draft')
                <div class="mt-3 flex flex-wrap gap-2">
                    <form action="{{ route('invoices.apply-layout', $invoice) }}" method="POST">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="invoice_layout" value="{{ $activeLayout->value }}">
                        <input type="hidden" name="use_company_layout" value="0">
                        <button type="submit" class="btn-secondary text-xs">Apply {{ $activeLayout->label() }} layout</button>
                    </form>
                    <form action="{{ route('invoices.apply-layout', $invoice) }}" method="POST">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="use_company_layout" value="1">
                        <button type="submit" class="btn-secondary text-xs">Use company default</button>
                    </form>
                </div>
                @if($activeLayout !== $effectiveLayout)
                    <p class="mt-2 text-xs text-amber-600">Previewing {{ $activeLayout->label() }}. Stored layout is {{ $effectiveLayout->label() }}.</p>
                @elseif($invoice->invoice_layout)
                    <p class="mt-2 text-xs text-slate-500">This invoice uses a custom layout override.</p>
                @else
                    <p class="mt-2 text-xs text-slate-500">Using company default layout.</p>
                @endif
            @endif
        </div>

        @include('invoices.partials.document-preview')
    </div>

    <div class="space-y-6">
        @if($invoice->creditedTotal() > 0 || $invoice->debitedTotal() > 0)
        <div class="glass-panel p-5">
            <h3 class="mb-3 font-semibold text-slate-900">Amount adjustments</h3>
            <p class="text-sm text-amber-600">Credited: {{ $currency }}{{ number_format($invoice->creditedTotal(), 2) }}</p>
            <p class="text-sm text-emerald-600">Debited: {{ $currency }}{{ number_format($invoice->debitedTotal(), 2) }}</p>
            <p class="mt-2 text-sm font-medium text-slate-900">Remaining: {{ $currency }}{{ number_format($invoice->remainingCreditable(), 2) }}</p>
        </div>
        @endif

        <div class="glass-panel p-5">
            <h3 class="mb-4 font-semibold text-slate-900">Client balance</h3>
            <p class="text-3xl font-bold text-teal-600">₹{{ number_format($clientBalance, 2) }}</p>
            <p class="mt-2 text-xs text-slate-500">Active invoices − credit notes + debit notes</p>
        </div>

        @if($invoice->bank_receipt)
        <div class="glass-panel p-5">
            <h3 class="mb-3 font-semibold text-slate-900">Bank receipt</h3>
            <a href="{{ asset('storage/'.$invoice->bank_receipt) }}" target="_blank" class="btn-secondary text-xs">View receipt</a>
        </div>
        @endif

        <div class="glass-panel p-5 text-sm text-slate-500">
            <p class="font-medium text-slate-600">Audit trail</p>
            <p class="mt-2">Finalized invoices cannot be edited. Use credit or debit notes to adjust amounts while preserving the original record.</p>
        </div>
    </div>
</div>

@if($invoice->creditNotes->isNotEmpty() || $invoice->debitNotes->isNotEmpty())
<div class="invoice-show-page mt-6 glass-panel overflow-hidden">
    <div class="border-b border-slate-200 px-5 py-4">
        <h3 class="font-semibold text-slate-900">Adjustments</h3>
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
                        <td class="font-mono text-slate-900">{{ $note->note_no }}</td>
                        <td>{{ $note->note_date->format('d M Y') }}</td>
                        <td>{{ $note->reason }}</td>
                        <td class="text-right text-rose-600">-{{ $currency }}{{ number_format($note->grand_total, 2) }}</td>
                        <td class="text-right">
                            <a href="{{ route('credit-notes.pdf', $note) }}" class="btn-secondary !px-3 !py-1.5 text-xs">PDF</a>
                        </td>
                    </tr>
                @endforeach
                @foreach($invoice->debitNotes as $note)
                    <tr>
                        <td><span class="badge badge-debit">Debit</span></td>
                        <td class="font-mono text-slate-900">{{ $note->note_no }}</td>
                        <td>{{ $note->note_date->format('d M Y') }}</td>
                        <td>{{ $note->reason }}</td>
                        <td class="text-right text-emerald-600">+{{ $currency }}{{ number_format($note->grand_total, 2) }}</td>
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
@endsection
