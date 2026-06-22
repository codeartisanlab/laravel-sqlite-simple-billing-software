<?php

namespace App\Services;

use App\Enums\AdjustmentNoteStatus;
use App\Enums\InvoiceStatus;
use App\Models\CreditNote;
use App\Models\Invoice;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreditNoteService
{
    public function issue(Invoice $invoice, array $items, string $reason, ?string $noteDate = null): CreditNote
    {
        if (! in_array($invoice->status, [InvoiceStatus::Sent, InvoiceStatus::Paid], true)) {
            throw ValidationException::withMessages([
                'invoice' => 'Credit notes can only be issued against sent or paid invoices.',
            ]);
        }

        $lineItems = $this->normalizeItems($items);

        if ($lineItems->isEmpty()) {
            throw ValidationException::withMessages([
                'items' => 'Please add at least one valid line item.',
            ]);
        }

        $taxableAmount = $lineItems->sum('amount');
        $tax = GstCalculator::calculate($taxableAmount, $invoice->client_state, (bool) $invoice->apply_gst);

        if ($tax['grand_total'] > $invoice->remainingCreditable() + 0.001) {
            throw ValidationException::withMessages([
                'items' => 'Credit note total exceeds the remaining adjustable balance on this invoice.',
            ]);
        }

        return DB::transaction(function () use ($invoice, $lineItems, $reason, $noteDate, $tax) {
            $creditNote = CreditNote::create([
                'invoice_id' => $invoice->id,
                'client_id' => $invoice->client_id,
                'note_no' => CreditNote::getNextNoteNumber(),
                'note_date' => $noteDate ?: now()->toDateString(),
                'client_name' => $invoice->client_name,
                'client_address' => $invoice->client_address,
                'client_contact_number' => $invoice->client_contact_number,
                'client_gstin' => $invoice->client_gstin,
                'client_state' => $invoice->client_state,
                'taxable_amount' => $tax['taxable_amount'],
                'cgst_amount' => $tax['cgst'],
                'sgst_amount' => $tax['sgst'],
                'igst_amount' => $tax['igst'],
                'grand_total' => $tax['grand_total'],
                'is_local' => $invoice->is_local,
                'apply_gst' => $invoice->apply_gst,
                'tax_type' => $tax['tax_type'],
                'exchange_rate' => $invoice->exchange_rate,
                'reason' => $reason,
                'status' => AdjustmentNoteStatus::Active,
            ]);

            $creditNote->items()->createMany($lineItems->all());

            $invoice->refresh();

            if ($invoice->remainingCreditable() <= 0.001) {
                $invoice->update(['status' => InvoiceStatus::Voided]);
            }

            return $creditNote->load('items');
        });
    }

    private function normalizeItems(array $items)
    {
        return collect($items)
            ->map(function ($item, $index) {
                return [
                    'description' => trim((string) ($item['description'] ?? '')),
                    'amount' => round((float) ($item['amount'] ?? 0), 2),
                    'sort_order' => $index,
                ];
            })
            ->filter(fn ($item) => $item['description'] !== '' && $item['amount'] > 0)
            ->values();
    }
}
