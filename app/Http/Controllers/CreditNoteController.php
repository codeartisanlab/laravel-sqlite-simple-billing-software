<?php

namespace App\Http\Controllers;

use App\Models\CompanySetting;
use App\Models\CreditNote;
use App\Models\Invoice;
use App\Services\CreditNoteService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class CreditNoteController extends Controller
{
    public function create(Invoice $invoice)
    {
        if (! in_array($invoice->status->value, ['sent', 'paid'], true)) {
            return redirect()
                ->route('invoices.show', $invoice)
                ->with('status', 'Credit notes can only be issued for sent or paid invoices.');
        }

        $invoice->load('items');
        $suggestedNoteNo = CreditNote::getNextNoteNumber();
        $remaining = $invoice->remainingCreditable();

        return view('credit-notes.create', compact('invoice', 'suggestedNoteNo', 'remaining'));
    }

    public function store(Request $request, Invoice $invoice, CreditNoteService $service)
    {
        $request->validate([
            'reason' => 'required|string|max:500',
            'note_date' => 'nullable|date',
            'items' => 'required|array|min:1',
            'items.*.description' => 'required|string|max:255',
            'items.*.amount' => 'required|numeric|min:0.01',
        ]);

        $creditNote = $service->issue(
            $invoice,
            $request->input('items', []),
            $request->reason,
            $request->note_date
        );

        return redirect()
            ->route('invoices.show', $invoice)
            ->with('status', "Credit note {$creditNote->note_no} issued successfully.");
    }

    public function downloadPDF(CreditNote $creditNote)
    {
        $creditNote->load(['items', 'invoice']);
        $company = CompanySetting::current();
        $tax = [
            'taxable_amount' => (float) $creditNote->taxable_amount,
            'cgst' => (float) $creditNote->cgst_amount,
            'sgst' => (float) $creditNote->sgst_amount,
            'igst' => (float) $creditNote->igst_amount,
            'total_tax' => (float) $creditNote->cgst_amount + (float) $creditNote->sgst_amount + (float) $creditNote->igst_amount,
            'grand_total' => (float) $creditNote->grand_total,
        ];

        $pdf = Pdf::loadView('credit-note-pdf', compact('creditNote', 'company', 'tax'));

        $safeName = str_replace(['/', '\\'], '-', $creditNote->note_no);

        return $pdf->download("CreditNote_{$safeName}.pdf");
    }
}
