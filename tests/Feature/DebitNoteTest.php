<?php

namespace Tests\Feature;

use App\Enums\InvoiceStatus;
use App\Models\Client;
use App\Models\Invoice;
use App\Services\CustomerBalanceService;
use App\Services\DebitNoteService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DebitNoteTest extends TestCase
{
    use RefreshDatabase;

    public function test_debit_note_increases_client_balance(): void
    {
        $client = Client::create(['name' => 'DN Client', 'state' => 'Punjab']);
        $invoice = Invoice::create([
            'client_id' => $client->id,
            'invoice_no' => 'CAL/25-26/701',
            'invoice_date' => '2026-06-20',
            'invoice_type' => 'tax_invoice',
            'status' => InvoiceStatus::Sent,
            'client_name' => 'DN Client',
            'client_state' => 'Punjab',
            'usd_amount' => 1000,
            'taxable_amount' => 1000,
            'grand_total' => 1000,
            'exchange_rate' => 1,
            'is_local' => true,
            'apply_gst' => false,
            'tax_type' => 'NONE',
        ]);

        app(DebitNoteService::class)->issue($invoice, [
            ['description' => 'Extra support', 'amount' => 500],
        ], 'Additional work');

        $balance = app(CustomerBalanceService::class)->forClient($client->id);

        $this->assertSame(1500.0, $balance);
        $this->assertDatabaseHas('debit_notes', [
            'invoice_id' => $invoice->id,
            'grand_total' => 500,
        ]);
    }
}
