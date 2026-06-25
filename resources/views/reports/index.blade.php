@extends('layouts.admin')

@section('title', 'Reports')
@section('page-title', 'Reports')
@section('page-subtitle', 'Sales and billing analytics')

@section('content')
<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
    <a href="{{ route('reports.party-wise') }}" class="stat-card transition hover:bg-slate-50">
        <h2 class="text-lg font-semibold text-slate-900">Party Ledger</h2>
        <p class="mt-2 text-sm text-slate-500">Per-client billing ledger with credits, debits, and net balance.</p>
    </a>
    <a href="{{ route('reports.sales') }}" class="stat-card transition hover:bg-slate-50">
        <h2 class="text-lg font-semibold text-slate-900">Date range</h2>
        <p class="mt-2 text-sm text-slate-500">Daily sales summary for any period.</p>
    </a>
    <a href="{{ route('reports.financial-year') }}" class="stat-card transition hover:bg-slate-50">
        <h2 class="text-lg font-semibold text-slate-900">Financial year</h2>
        <p class="mt-2 text-sm text-slate-500">FY totals with local and export split.</p>
    </a>
</div>
@endsection
