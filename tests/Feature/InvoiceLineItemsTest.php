<?php

namespace Tests\Feature;

use App\Http\Controllers\InvoiceController;
use App\Models\Client;
use App\Models\Invoice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class InvoiceLineItemsTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_stores_multiple_line_items_under_single_invoice(): void
    {
        $request = Request::create('/store', 'POST', [
            'invoice_no' => 'CAL/25-26/101',
            'invoice_date' => '2026-04-04',
            'invoice_type' => 'tax_invoice',
            'client_name' => 'Acme Global LLC',
            'client_contact_number' => '+966501234567',
            'client_address' => 'Riyadh, Saudi Arabia',
            'client_state' => 'Foreign',
            'exchange_rate' => 83.4567,
            'purpose_code' => 'April retainer',
            'items' => [
                [
                    'description' => 'Backend development',
                    'amount' => 1500.25,
                ],
                [
                    'description' => 'Frontend implementation',
                    'amount' => 2300.75,
                ],
            ],
        ]);
        $request->headers->set('Accept', 'application/json');
        $request->headers->set('X-Requested-With', 'XMLHttpRequest');

        $response = app(InvoiceController::class)->store($request);

        $this->assertSame(200, $response->getStatusCode());
        $data = $response->getData(true);
        $this->assertSame('Invoice saved as draft.', $data['message']);
        $this->assertArrayHasKey('invoice_id', $data);

        $this->assertDatabaseHas('invoices', [
            'invoice_no' => 'CAL/25-26/101',
            'client_name' => 'Acme Global LLC',
            'client_contact_number' => '+966501234567',
            'invoice_type' => 'tax_invoice',
            'status' => 'draft',
            'usd_amount' => 3801.00,
            'exchange_rate' => 83.4567,
            'client_state' => 'Foreign',
            'apply_gst' => 0,
            'tax_type' => 'NONE',
            'is_local' => 0,
        ]);

        $invoice = Invoice::with('items')->where('invoice_no', 'CAL/25-26/101')->firstOrFail();

        $this->assertCount(2, $invoice->items);
        $this->assertNotNull($invoice->client_id);
        $this->assertSame(
            ['Backend development', 'Frontend implementation'],
            $invoice->items->pluck('description')->all()
        );
        $this->assertSame(
            [1500.25, 2300.75],
            $invoice->items->pluck('amount')->map(fn ($amount) => (float) $amount)->all()
        );

        $client = Client::firstOrFail();

        $this->assertSame('Acme Global LLC', $client->name);
        $this->assertSame('+966501234567', $client->contact_number);
        $this->assertSame('Riyadh, Saudi Arabia', $client->address);
        $this->assertSame('Foreign', $client->state);
        $this->assertNull($client->gstin);
    }

    public function test_it_requires_exchange_rate_for_foreign_invoices(): void
    {
        $request = Request::create('/store', 'POST', [
            'invoice_no' => 'CAL/25-26/102',
            'invoice_date' => '2026-04-04',
            'invoice_type' => 'tax_invoice',
            'client_name' => 'Acme Global LLC',
            'client_contact_number' => '+966501234567',
            'client_address' => 'Riyadh, Saudi Arabia',
            'client_state' => 'Foreign',
            'items' => [
                [
                    'description' => 'Backend development',
                    'amount' => 1500.25,
                ],
            ],
        ]);
        $request->headers->set('Accept', 'application/json');
        $request->headers->set('X-Requested-With', 'XMLHttpRequest');

        $this->expectException(ValidationException::class);

        app(InvoiceController::class)->store($request);

        $this->assertDatabaseMissing('invoices', [
            'invoice_no' => 'CAL/25-26/102',
        ]);
    }

    public function test_it_can_store_local_invoice_without_applying_gst(): void
    {
        $request = Request::create('/store', 'POST', [
            'invoice_no' => 'CAL/25-26/103',
            'invoice_date' => '2026-04-04',
            'invoice_type' => 'proforma_invoice',
            'client_name' => 'Punjab Client',
            'client_contact_number' => '9876543210',
            'client_address' => 'Ludhiana, Punjab',
            'client_state' => 'Punjab',
            'client_gstin' => '03ABCDE1234F1Z5',
            'items' => [
                [
                    'description' => 'Support services',
                    'amount' => 1000.00,
                ],
            ],
        ]);
        $request->headers->set('Accept', 'application/json');
        $request->headers->set('X-Requested-With', 'XMLHttpRequest');

        $response = app(InvoiceController::class)->store($request);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertDatabaseHas('invoices', [
            'invoice_no' => 'CAL/25-26/103',
            'client_state' => 'Punjab',
            'is_local' => 1,
            'apply_gst' => 0,
            'invoice_type' => 'proforma_invoice',
            'tax_type' => 'NONE',
            'client_gstin' => '03ABCDE1234F1Z5',
            'taxable_amount' => 1000.00,
            'grand_total' => 1000.00,
        ]);
    }

    public function test_it_persists_gst_amounts_for_taxable_local_invoice(): void
    {
        $request = Request::create('/store', 'POST', [
            'invoice_no' => 'CAL/25-26/104',
            'invoice_date' => '2026-04-04',
            'invoice_type' => 'tax_invoice',
            'client_name' => 'GST Client',
            'client_address' => 'Ludhiana, Punjab',
            'client_state' => 'Punjab',
            'apply_gst' => 1,
            'items' => [
                ['description' => 'Services', 'amount' => 1000.00],
            ],
        ]);
        $request->headers->set('Accept', 'application/json');
        $request->headers->set('X-Requested-With', 'XMLHttpRequest');

        $response = app(InvoiceController::class)->store($request);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertDatabaseHas('invoices', [
            'invoice_no' => 'CAL/25-26/104',
            'taxable_amount' => 1000.00,
            'cgst_amount' => 90.00,
            'sgst_amount' => 90.00,
            'igst_amount' => 0.00,
            'grand_total' => 1180.00,
            'tax_type' => 'CGST_SGST',
        ]);
    }
}
