<?php

namespace App\Http\Controllers;

use App\Enums\InvoiceLayout;
use App\Enums\InvoiceStatus;
use App\Models\Client;
use App\Models\CompanySetting;
use App\Models\Invoice;
use App\Services\CustomerBalanceService;
use App\Services\GstCalculator;
use App\Support\InvoicePreviewFactory;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        $selectedMonth = $request->get('month');
        $statusFilter = $request->get('status');
        $search = $request->get('search');

        $query = Invoice::query();

        if ($selectedMonth) {
            $query->where('invoice_date', 'like', $selectedMonth.'%');
        }

        if ($statusFilter && in_array($statusFilter, ['draft', 'sent', 'paid', 'voided'], true)) {
            $query->where('status', $statusFilter);
        }

        $invoices = $query
            ->search($search)
            ->with('items')
            ->orderByDesc('invoice_date')
            ->paginate(15)
            ->withQueryString();

        return view('invoices.index', compact('invoices', 'selectedMonth', 'statusFilter', 'search'));
    }

    public function show(Request $request, Invoice $invoice, CustomerBalanceService $balanceService)
    {
        $invoice->load(['items', 'creditNotes.items', 'debitNotes.items', 'client']);
        $company = CompanySetting::current();
        $tax = GstCalculator::forInvoice($invoice);
        $clientBalance = $invoice->client_id
            ? $balanceService->forClient($invoice->client_id)
            : 0.0;
        $effectiveLayout = $invoice->effectiveLayout();
        $activeLayout = $request->get('layout')
            ? (InvoiceLayout::tryFromString($request->get('layout')) ?? $effectiveLayout)
            : $effectiveLayout;
        $previewLayout = $activeLayout->value;
        $invoiceLayouts = InvoiceLayout::cases();

        return view('invoices.show', compact(
            'invoice',
            'company',
            'tax',
            'clientBalance',
            'previewLayout',
            'activeLayout',
            'effectiveLayout',
            'invoiceLayouts',
        ));
    }

    public function create()
    {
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

        $suggestedInvoiceNo = Invoice::getNextInvoiceNumber();
        $company = CompanySetting::current();
        $defaultGstRate = $company->default_gst_rate;
        $defaultInvoiceLayout = $company->invoice_layout ?? 'classic';
        $invoiceLayouts = InvoiceLayout::cases();

        return view('invoices.create', compact(
            'clients',
            'clientOptions',
            'suggestedInvoiceNo',
            'defaultGstRate',
            'defaultInvoiceLayout',
            'invoiceLayouts',
        ));
    }

    public function edit(Invoice $invoice)
    {
        if (! $invoice->isEditable()) {
            return redirect()
                ->route('invoices.show', $invoice)
                ->with('status', 'Only draft invoices can be edited.');
        }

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

        $invoice->load('items');
        $company = CompanySetting::current();
        $defaultGstRate = $company->default_gst_rate;
        $defaultInvoiceLayout = $company->invoice_layout ?? 'classic';
        $invoiceLayouts = InvoiceLayout::cases();
        $layoutPreviewTax = GstCalculator::forInvoice($invoice);
        $layoutPreviewLayout = $invoice->invoice_layout ?? $defaultInvoiceLayout;

        return view('invoices.edit', compact(
            'invoice',
            'clients',
            'clientOptions',
            'defaultGstRate',
            'defaultInvoiceLayout',
            'invoiceLayouts',
            'company',
            'layoutPreviewTax',
            'layoutPreviewLayout',
        ));
    }

    public function gstPreview(Request $request)
    {
        $request->validate([
            'taxable_amount' => 'required|numeric|min:0',
            'client_state' => 'required|string',
            'apply_gst' => 'nullable|boolean',
        ]);

        return response()->json(
            GstCalculator::calculate(
                (float) $request->taxable_amount,
                $request->client_state,
                $request->boolean('apply_gst')
            )
        );
    }

    public function preview(Request $request)
    {
        $request->validate([
            'layout' => 'nullable|in:classic,modern,minimal',
            'invoice_no' => 'nullable|string|max:50',
            'invoice_date' => 'nullable|date',
            'invoice_type' => 'nullable|in:tax_invoice,proforma_invoice',
            'client_name' => 'nullable|string|max:255',
            'client_contact_number' => 'nullable|string|max:30',
            'client_address' => 'nullable|string',
            'client_state' => 'nullable|string',
            'apply_gst' => 'nullable|boolean',
            'exchange_rate' => 'nullable|numeric|min:0.0001',
            'client_gstin' => 'nullable|string|max:20',
            'purpose_code' => 'nullable|string|max:255',
            'items' => 'nullable|array',
            'items.*.description' => 'nullable|string|max:255',
            'items.*.amount' => 'nullable|numeric|min:0',
        ]);

        $company = CompanySetting::current();
        $invoice = InvoicePreviewFactory::fromWizardRequest($request, $company);
        $tax = GstCalculator::forInvoice($invoice);
        $previewLayout = $company->resolveInvoiceLayout($request->get('layout'))->value;

        return view('invoices.partials.document-preview', compact('invoice', 'company', 'tax', 'previewLayout'));
    }

    public function applyLayout(Request $request, Invoice $invoice)
    {
        if (! $invoice->isEditable()) {
            return back()->with('status', 'Only draft invoices can change layout.');
        }

        $validated = $request->validate([
            'invoice_layout' => 'nullable|in:classic,modern,minimal',
            'use_company_layout' => 'nullable|boolean',
        ]);

        $layout = $request->boolean('use_company_layout')
            ? null
            : ($validated['invoice_layout'] ?? null);

        $invoice->update(['invoice_layout' => $layout]);

        return redirect()
            ->route('invoices.show', $invoice)
            ->with('status', 'Invoice layout updated.');
    }

    public function store(Request $request)
    {
        $invoice = $this->persistInvoice($request);

        if ($request->ajax() || $request->expectsJson()) {
            return response()->json([
                'message' => 'Invoice saved as draft.',
                'invoice_id' => $invoice->id,
                'redirect_url' => route('invoices.show', $invoice),
            ]);
        }

        return redirect()
            ->route('invoices.show', $invoice)
            ->with('status', 'Invoice saved as draft.');
    }

    public function update(Request $request, Invoice $invoice)
    {
        if (! $invoice->isEditable()) {
            throw ValidationException::withMessages([
                'invoice' => 'Only draft invoices can be updated.',
            ]);
        }

        $request->validate([
            'invoice_no' => 'required|unique:invoices,invoice_no,'.$invoice->id,
        ]);

        $invoice = $this->persistInvoice($request, $invoice);

        if ($request->ajax() || $request->expectsJson()) {
            return response()->json([
                'message' => 'Draft invoice updated.',
                'invoice_id' => $invoice->id,
                'redirect_url' => route('invoices.show', $invoice),
            ]);
        }

        return redirect()
            ->route('invoices.show', $invoice)
            ->with('status', 'Draft invoice updated.');
    }

    public function send(Invoice $invoice)
    {
        if ($invoice->status !== InvoiceStatus::Draft) {
            return back()->with('status', 'Only draft invoices can be sent.');
        }

        $invoice->update(['status' => InvoiceStatus::Sent]);

        return redirect()
            ->route('invoices.show', $invoice)
            ->with('status', 'Invoice marked as sent. Amounts are now locked.');
    }

    public function markPaid(Invoice $invoice)
    {
        if ($invoice->status !== InvoiceStatus::Sent) {
            return back()->with('status', 'Only sent invoices can be marked as paid.');
        }

        $invoice->update(['status' => InvoiceStatus::Paid]);

        return redirect()
            ->route('invoices.show', $invoice)
            ->with('status', 'Invoice marked as paid.');
    }

    public function void(Invoice $invoice)
    {
        if ($invoice->status !== InvoiceStatus::Draft) {
            return back()->with('status', 'Only draft invoices can be voided. Use a credit note for finalized invoices.');
        }

        $invoice->update(['status' => InvoiceStatus::Voided]);

        return redirect()
            ->route('invoices.index')
            ->with('status', 'Draft invoice voided.');
    }

    public function downloadPDF($id)
    {
        $invoice = Invoice::with('items')->findOrFail($id);

        if ($invoice->status === InvoiceStatus::Draft) {
            abort(403, 'Draft invoices cannot be downloaded as PDF. Send the invoice first.');
        }

        $company = CompanySetting::current();
        $tax = GstCalculator::forInvoice($invoice);

        $pdf = Pdf::loadView($invoice->layoutViewFor('pdf'), compact('invoice', 'company', 'tax'));

        $safeName = str_replace(['/', '\\'], '-', $invoice->invoice_no);

        return $pdf->download("Invoice_{$safeName}.pdf");
    }

    public function exportGSTR1(Request $request)
    {
        $selectedMonth = $request->get('month');
        $query = Invoice::query()
            ->excludingDraftAndVoided()
            ->where('invoice_type', 'tax_invoice');

        if ($selectedMonth) {
            $query->where('invoice_date', 'like', $selectedMonth.'%');
        }

        $invoices = $query->with(['items', 'creditNotes'])->get();
        $company = CompanySetting::current();

        $json_data = [
            'gstin' => $company->gstin,
            'fp' => $selectedMonth ? date('mY', strtotime($selectedMonth)) : date('mY'),
            'cur_gt' => 0,
            'exp' => [
                [
                    'exp_typ' => 'WOPAY',
                    'inv' => $invoices->map(function ($inv) {
                        $totalInr = round($inv->usd_amount * $inv->exchange_rate, 2);
                        $creditInr = round($inv->creditNotes->where('status', 'active')->sum('grand_total'), 2);

                        return [
                            'inum' => $inv->invoice_no,
                            'idt' => date('d-m-Y', strtotime($inv->invoice_date)),
                            'val' => max(0, $totalInr - $creditInr),
                            'itms' => [
                                [
                                    'num' => 1,
                                    'it_rt' => 0,
                                    'txval' => max(0, $totalInr - $creditInr),
                                    'iamt' => 0,
                                ],
                            ],
                        ];
                    }),
                ],
            ],
        ];

        $fileName = 'GSTR1_'.($selectedMonth ?: 'All').'_'.time().'.json';

        return response()->json($json_data, 200, [
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ]);
    }

    private function persistInvoice(Request $request, ?Invoice $invoice = null): Invoice
    {
        $uniqueRule = $invoice
            ? 'required|unique:invoices,invoice_no,'.$invoice->id
            : 'required|unique:invoices';

        $request->validate([
            'invoice_no' => $uniqueRule,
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
            'invoice_layout' => 'nullable|in:classic,modern,minimal',
            'use_company_layout' => 'nullable|boolean',
            'save_layout_as_default' => 'nullable|boolean',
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
            throw ValidationException::withMessages([
                'items' => 'Please add at least one valid line item.',
            ]);
        }

        $totalAmount = $items->sum('amount');
        $defaultPurpose = $items->count() === 1
            ? $items->first()['description']
            : 'Multiple line items';

        $isLocal = ($request->client_state !== 'Foreign');
        $applyGst = $request->boolean('apply_gst') && $isLocal;

        if (! $isLocal && ! $request->filled('exchange_rate')) {
            throw ValidationException::withMessages([
                'exchange_rate' => 'Exchange rate is required for foreign invoices.',
            ]);
        }

        $tax = GstCalculator::calculate($totalAmount, $request->client_state, $applyGst);

        $path = $invoice?->bank_receipt;
        if ($request->hasFile('bank_receipt')) {
            $path = $request->file('bank_receipt')->store('receipts', 'public');
        }

        return DB::transaction(function () use ($request, $items, $totalAmount, $defaultPurpose, $isLocal, $applyGst, $tax, $path, $invoice) {
            $client = Client::updateOrCreate(
                ['name' => trim((string) $request->client_name)],
                [
                    'contact_number' => $request->client_contact_number,
                    'address' => $request->client_address,
                    'state' => $request->client_state,
                    'gstin' => $isLocal ? $request->client_gstin : null,
                ]
            );

            $payload = [
                'client_id' => $client->id,
                'invoice_no' => $request->invoice_no,
                'invoice_date' => $request->invoice_date ?: now()->toDateString(),
                'invoice_type' => $request->invoice_type,
                'status' => InvoiceStatus::Draft,
                'client_name' => $request->client_name,
                'client_address' => $request->client_address,
                'client_contact_number' => $request->client_contact_number,
                'usd_amount' => $totalAmount,
                'taxable_amount' => $tax['taxable_amount'],
                'cgst_amount' => $tax['cgst'],
                'sgst_amount' => $tax['sgst'],
                'igst_amount' => $tax['igst'],
                'grand_total' => $tax['grand_total'],
                'exchange_rate' => $isLocal ? 1 : $request->exchange_rate,
                'bank_receipt' => $path,
                'client_state' => $request->client_state,
                'is_local' => $isLocal,
                'apply_gst' => $applyGst,
                'tax_type' => $tax['tax_type'],
                'client_gstin' => $request->client_gstin,
                'purpose_code' => $request->purpose_code ?: $defaultPurpose,
                'invoice_layout' => $request->boolean('use_company_layout')
                    ? null
                    : $request->input('invoice_layout'),
            ];

            if ($request->boolean('save_layout_as_default') && $request->filled('invoice_layout')) {
                CompanySetting::current()->update([
                    'invoice_layout' => $request->input('invoice_layout'),
                ]);
            }

            if ($invoice) {
                $invoice->update($payload);
                $invoice->items()->delete();
                $invoice->items()->createMany($items->all());

                return $invoice->fresh(['items']);
            }

            $invoice = Invoice::create($payload);
            $invoice->items()->createMany($items->all());

            return $invoice;
        });
    }
}
