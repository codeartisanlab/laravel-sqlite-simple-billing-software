@extends('layouts.admin')

@section('title', 'Sales Report')
@section('page-title', 'Date Range Report')
@section('page-subtitle', 'Sales summary by date')

@section('content')
@include('reports._filters')

<div class="glass-panel overflow-hidden">
    <table class="data-table">
        <thead>
            <tr>
                <th>Date</th>
                <th>Invoices</th>
                <th>Taxable</th>
                <th>Total tax</th>
                <th>Grand total</th>
            </tr>
        </thead>
        <tbody>
            @forelse($paginatedRows as $row)
                <tr>
                    <td class="text-slate-900">{{ \Carbon\Carbon::parse($row['date'])->format('d M Y') }}</td>
                    <td>{{ $row['invoice_count'] }}</td>
                    <td>₹{{ number_format($row['taxable_amount'], 2) }}</td>
                    <td>₹{{ number_format($row['total_tax'], 2) }}</td>
                    <td class="font-medium text-slate-900">₹{{ number_format($row['grand_total'], 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="py-10 text-center text-slate-500">No data for selected filters.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
    @include('partials.pagination', ['paginator' => $paginatedRows])
</div>
@endsection
