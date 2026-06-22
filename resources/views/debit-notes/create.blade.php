@extends('layouts.admin')

@section('title', 'Debit Note')
@section('page-title', 'Issue debit note')
@section('page-subtitle', 'Against '.$invoice->invoice_no)

@section('content')
<div class="glass-panel max-w-3xl p-6">
    <form action="{{ route('debit-notes.store', $invoice) }}" method="POST" class="space-y-5">
        @csrf

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label class="glass-label">Suggested note no</label>
                <input type="text" value="{{ $suggestedNoteNo }}" class="glass-input font-mono" disabled>
            </div>
            <div>
                <label class="glass-label" for="note_date">Note date</label>
                <input type="date" name="note_date" id="note_date" value="{{ date('Y-m-d') }}" class="glass-input" required>
            </div>
        </div>

        <div>
            <label class="glass-label" for="reason">Reason</label>
            <textarea name="reason" id="reason" rows="2" class="glass-input" placeholder="e.g. Additional support charges" required>{{ old('reason') }}</textarea>
        </div>

        <div id="lineItemsContainer" class="space-y-3">
            <div class="line-item-row grid gap-3 sm:grid-cols-12">
                <div class="sm:col-span-8">
                    <input type="text" name="items[0][description]" class="glass-input" placeholder="Description" required>
                </div>
                <div class="sm:col-span-4">
                    <input type="number" step="0.01" min="0.01" name="items[0][amount]" class="glass-input" placeholder="Amount" required>
                </div>
            </div>
        </div>

        <button type="button" id="addItemBtn" class="btn-secondary text-xs">+ Add line</button>

        <div class="flex gap-3 pt-4">
            <button type="submit" class="btn-primary">Issue debit note</button>
            <a href="{{ route('invoices.show', $invoice) }}" class="btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<script>
document.getElementById('addItemBtn')?.addEventListener('click', function () {
    const container = document.getElementById('lineItemsContainer');
    const index = container.children.length;
    const row = document.createElement('div');
    row.className = 'line-item-row grid gap-3 sm:grid-cols-12';
    row.innerHTML = `
        <div class="sm:col-span-8"><input type="text" name="items[${index}][description]" class="glass-input" placeholder="Description" required></div>
        <div class="sm:col-span-4"><input type="number" step="0.01" min="0.01" name="items[${index}][amount]" class="glass-input" placeholder="Amount" required></div>
    `;
    container.appendChild(row);
});
</script>
@endsection
