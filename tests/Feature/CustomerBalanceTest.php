<?php

namespace Tests\Feature;

use App\Enums\InvoiceStatus;
use App\Models\Client;
use App\Models\Invoice;
use App\Services\CreditNoteService;
use App\Services\CustomerBalanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerBalanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_balance_formula(): void
    {
        $client = Client::create(['name' => 'Balance Client', 'state' => 'Punjab']);

        $invoice = Invoice::create([
            'client_id' => $client->id,
            'invoice_no' => 'CAL/25-26/801',
            'invoice_date' => '2026-06-20',
            'invoice_type' => 'tax_invoice',
            'status' => InvoiceStatus::Sent,
            'client_name' => 'Balance Client',
            'client_state' => 'Punjab',
            'usd_amount' => 2000,
            'taxable_amount' => 2000,
            'grand_total' => 2000,
            'exchange_rate' => 1,
            'is_local' => true,
            'apply_gst' => false,
            'tax_type' => 'NONE',
        ]);

        $invoice->items()->create(['description' => 'A', 'amount' => 2000, 'sort_order' => 0]);

        app(CreditNoteService::class)->issue($invoice, [
            ['description' => 'Credit', 'amount' => 500],
        ], 'Adjustment');

        $balance = app(CustomerBalanceService::class)->forClient($client->id);

        $this->assertSame(1500.0, $balance);
    }
}
