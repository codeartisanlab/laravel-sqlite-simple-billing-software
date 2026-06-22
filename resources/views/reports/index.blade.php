@extends('layouts.admin')

@section('title', 'Reports')
@section('page-title', 'Reports')
@section('page-subtitle', 'Sales and billing analytics')

@section('content')
<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
    <a href="{{ route('reports.party-wise') }}" class="stat-card transition hover:bg-white/[0.08]">
        <h2 class="text-lg font-semibold text-white">Party Ledger</h2>
        <p class="mt-2 text-sm text-slate-400">Per-client billing ledger with credits, debits, and net balance.</p>
    </a>
    <a href="{{ route('reports.sales') }}" class="stat-card transition hover:bg-white/[0.08]">
        <h2 class="text-lg font-semibold text-white">Date range</h2>
        <p class="mt-2 text-sm text-slate-400">Daily sales summary for any period.</p>
    </a>
    <a href="{{ route('reports.financial-year') }}" class="stat-card transition hover:bg-white/[0.08]">
        <h2 class="text-lg font-semibold text-white">Financial year</h2>
        <p class="mt-2 text-sm text-slate-400">FY totals with local and export split.</p>
    </a>
</div>
@endsection
