<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Invoice;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;

class InvoiceController extends Controller
{
    /**
     * Show the Dashboard Panel
     */
public function create(Request $request)
{
    // Month filter input se lein (agar nahi hai to null)
    $selectedMonth = $request->get('month'); 

    $query = \App\Models\Invoice::query();

    // Agar month select kiya hai, toh filter lagayein
    if ($selectedMonth) {
        $query->where('invoice_date', 'like', $selectedMonth . '%');
    }

    // Saare invoices fetch karein (Latest pehle)
    $invoices = $query->with('items')->orderBy('invoice_date', 'desc')->get();
    $clients = Client::orderBy('name')->get();
    $clientOptions = $clients->mapWithKeys(function ($client) {
        return [
            $client->id => [
                'name' => $client->name,
                'contact_number' => $client->contact_number,
                'address' => $client->address,
                'state' => $client->state,
                'gstin' => $client->gstin,
            ],
        ];
    });

    return view('invoice-panel', compact('invoices', 'selectedMonth', 'clients', 'clientOptions'));
}

    /**
     * Save Invoice Data (AJAX)
     */
    public function store(Request $request) {
        $request->validate([
            'invoice_no' => 'required|unique:invoices',
            'invoice_type' => 'required|in:tax_invoice,proforma_invoice',
            'client_name' => 'required',
            'client_contact_number' => 'nullable|string|max:30',
            'client_address' => 'nullable|string',
            'client_state' => 'required',
            'apply_gst' => 'nullable|boolean',
            'exchange_rate' => 'nullable|numeric|min:0.0001',
            'client_gstin' => 'nullable|string|max:20',
            'bank_receipt' => 'nullable|mimes:pdf,jpg,png|max:2048',
            'items' => 'required|array|min:1',
            'items.*.description' => 'required|string|max:255',
            'items.*.amount' => 'required|numeric|min:0.01',
        ]);

        $items = collect($request->input('items', []))
            ->map(function ($item, $index) {
                return [
                    'description' => trim((string) ($item['description'] ?? '')),
                    'amount' => round((float) ($item['amount'] ?? 0), 2),
                    'sort_order' => $index,
                ];
            })
            ->filter(fn ($item) => $item['description'] !== '' && $item['amount'] > 0)
            ->values();

        if ($items->isEmpty()) {
            return response()->json([
                'message' => 'Please add at least one valid line item.',
            ], 422);
        }

        $totalAmount = $items->sum('amount');
        $defaultPurpose = $items->count() === 1
            ? $items->first()['description']
            : 'Multiple line items';

        // 1. Determine Tax Logic based on State
        $isLocal = ($request->client_state !== 'Foreign');
        $applyGst = $request->boolean('apply_gst') && $isLocal;
        $taxType = 'NONE';

        if (!$isLocal && !$request->filled('exchange_rate')) {
            return response()->json([
                'message' => 'Exchange rate is required for foreign invoices.',
            ], 422);
        }
        
        if ($applyGst) {
            // Punjab is the base state (Intra-state)
            $taxType = ($request->client_state === 'Punjab') ? 'CGST_SGST' : 'IGST';
        }

        // 2. Handle File Upload (Bank Receipt)
        $path = null;
        if ($request->hasFile('bank_receipt')) {
            $path = $request->file('bank_receipt')->store('receipts', 'public');
        }

        // 3. Save invoice with all line items in one transaction
        DB::transaction(function () use ($request, $items, $totalAmount, $defaultPurpose, $isLocal, $applyGst, $taxType, $path) {
            $client = Client::updateOrCreate(
                ['name' => trim((string) $request->client_name)],
                [
                    'contact_number' => $request->client_contact_number,
                    'address' => $request->client_address,
                    'state' => $request->client_state,
                    'gstin' => $isLocal ? $request->client_gstin : null,
                ]
            );

            $invoice = Invoice::create([
                'client_id'      => $client->id,
                'invoice_no'     => $request->invoice_no,
                'invoice_date'   => $request->invoice_date ?: now()->toDateString(),
                'invoice_type'   => $request->invoice_type,
                'client_name'    => $request->client_name,
                'client_address' => $request->client_address,
                'client_contact_number' => $request->client_contact_number,
                'usd_amount'     => $totalAmount,
                'exchange_rate'  => $isLocal ? 1 : $request->exchange_rate,
                'bank_receipt'   => $path,
                'client_state'   => $request->client_state,
                'is_local'       => $isLocal,
                'apply_gst'      => $applyGst,
                'tax_type'       => $taxType,
                'client_gstin'   => $request->client_gstin,
                'purpose_code'   => $request->purpose_code ?: $defaultPurpose,
            ]);

            $invoice->items()->createMany($items->all());
        });

        return response()->json(['message' => 'Invoice saved successfully!']);
    }

    /**
     * Generate and Download PDF
     */
    public function downloadPDF($id)
    {
        $invoice = Invoice::with('items')->findOrFail($id);
        
        // We calculate totals on the fly in the view
        $pdf = Pdf::loadView('pdf-template', compact('invoice'));
        
        // Remove slashes for file saving to prevent 500 error
        $safeName = str_replace(['/', '\\'], '-', $invoice->invoice_no);
        return $pdf->download("Invoice_{$safeName}.pdf");
    }

    public function exportGSTR1(Request $request)
    {
        $selectedMonth = $request->get('month');
        $query = \App\Models\Invoice::query();

        if ($selectedMonth) {
            $query->where('invoice_date', 'like', $selectedMonth . '%');
        }

        $invoices = $query->with('items')->get();

        // GSTR-1 JSON Structure
        $json_data = [
            "gstin" => env('COMPANY_GSTIN'),
            "fp" => $selectedMonth ? date('mY', strtotime($selectedMonth)) : date('mY'),
            "cur_gt" => 0,
            "exp" => [
                [
                    "exp_typ" => "WOPAY", // Without Payment of Tax (Export under LUT)
                    "inv" => $invoices->map(function($inv) {
                        $totalInr = round($inv->usd_amount * $inv->exchange_rate, 2);
                        return [
                            "inum" => $inv->invoice_no,
                            "idt" => date('d-m-Y', strtotime($inv->invoice_date)),
                            "val" => $totalInr,
                            "itms" => [
                                [
                                    "num" => 1,
                                    "it_rt" => 0, // 0% as it is export under LUT
                                    "txval" => $totalInr,
                                    "iamt" => 0
                                ]
                            ]
                        ];
                    })
                ]
            ]
        ];

        $fileName = 'GSTR1_' . ($selectedMonth ?: 'All') . '_' . time() . '.json';
        
        return response()->json($json_data, 200, [
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ]);
    }

}
