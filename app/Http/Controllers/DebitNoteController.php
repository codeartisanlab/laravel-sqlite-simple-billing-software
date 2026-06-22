<?php

namespace App\Http\Controllers;

use App\Models\CompanySetting;
use App\Models\DebitNote;
use App\Models\Invoice;
use App\Services\DebitNoteService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class DebitNoteController extends Controller
{
    public function create(Invoice $invoice)
    {
        if (! in_array($invoice->status->value, ['sent', 'paid'], true)) {
            return redirect()
                ->route('invoices.show', $invoice)
                ->with('status', 'Debit notes can only be issued for sent or paid invoices.');
        }

        $invoice->load('items');
        $suggestedNoteNo = DebitNote::getNextNoteNumber();

        return view('debit-notes.create', compact('invoice', 'suggestedNoteNo'));
    }

    public function store(Request $request, Invoice $invoice, DebitNoteService $service)
    {
        $request->validate([
            'reason' => 'required|string|max:500',
            'note_date' => 'nullable|date',
            'items' => 'required|array|min:1',
            'items.*.description' => 'required|string|max:255',
            'items.*.amount' => 'required|numeric|min:0.01',
        ]);

        $debitNote = $service->issue(
            $invoice,
            $request->input('items', []),
            $request->reason,
            $request->note_date
        );

        return redirect()
            ->route('invoices.show', $invoice)
            ->with('status', "Debit note {$debitNote->note_no} issued successfully.");
    }

    public function downloadPDF(DebitNote $debitNote)
    {
        $debitNote->load(['items', 'invoice']);
        $company = CompanySetting::current();
        $tax = [
            'taxable_amount' => (float) $debitNote->taxable_amount,
            'cgst' => (float) $debitNote->cgst_amount,
            'sgst' => (float) $debitNote->sgst_amount,
            'igst' => (float) $debitNote->igst_amount,
            'total_tax' => (float) $debitNote->cgst_amount + (float) $debitNote->sgst_amount + (float) $debitNote->igst_amount,
            'grand_total' => (float) $debitNote->grand_total,
        ];

        $pdf = Pdf::loadView('debit-note-pdf', compact('debitNote', 'company', 'tax'));

        $safeName = str_replace(['/', '\\'], '-', $debitNote->note_no);

        return $pdf->download("DebitNote_{$safeName}.pdf");
    }
}
