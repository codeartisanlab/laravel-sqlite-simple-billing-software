<?php

namespace Tests\Feature;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Services\CreditNoteService;
use App\Services\CustomerBalanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CreditNoteTest extends TestCase
{
    use RefreshDatabase;

    public function test_credit_note_reduces_client_balance(): void
    {
        $invoice = $this->createSentInvoice(1000, true);
        $service = app(CreditNoteService::class);

        $service->issue($invoice, [
            ['description' => 'Partial refund', 'amount' => 200],
        ], 'Service downgrade');

        $balance = app(CustomerBalanceService::class)->forClient($invoice->client_id);

        $this->assertSame(944.0, $balance);
        $this->assertDatabaseHas('credit_notes', [
            'invoice_id' => $invoice->id,
            'status' => 'active',
        ]);
    }

    public function test_full_credit_note_voids_invoice(): void
    {
        $invoice = $this->createSentInvoice(1000, false);
        $service = app(CreditNoteService::class);

        $service->issue($invoice, [
            ['description' => 'Full cancellation', 'amount' => 1000],
        ], 'Invoice cancelled');

        $this->assertSame(InvoiceStatus::Voided, $invoice->fresh()->status);
    }

    public function test_credit_note_cannot_exceed_remaining_balance(): void
    {
        $invoice = $this->createSentInvoice(1000, false);
        $service = app(CreditNoteService::class);

        $this->expectException(ValidationException::class);

        $service->issue($invoice, [
            ['description' => 'Too much', 'amount' => 1500],
        ], 'Invalid credit');
    }

    private function createSentInvoice(float $amount, bool $applyGst): Invoice
    {
        $invoice = Invoice::create([
            'client_id' => \App\Models\Client::create([
                'name' => 'CN Client '.uniqid(),
                'state' => 'Punjab',
            ])->id,
            'invoice_no' => 'CAL/25-26/'.random_int(500, 599),
            'invoice_date' => '2026-06-20',
            'invoice_type' => 'tax_invoice',
            'status' => InvoiceStatus::Sent,
            'client_name' => 'CN Client',
            'client_state' => 'Punjab',
            'usd_amount' => $amount,
            'taxable_amount' => $amount,
            'cgst_amount' => $applyGst ? 90 : 0,
            'sgst_amount' => $applyGst ? 90 : 0,
            'grand_total' => $applyGst ? 1180 : $amount,
            'exchange_rate' => 1,
            'is_local' => true,
            'apply_gst' => $applyGst,
            'tax_type' => $applyGst ? 'CGST_SGST' : 'NONE',
        ]);

        $invoice->items()->create([
            'description' => 'Services',
            'amount' => $amount,
            'sort_order' => 0,
        ]);

        return $invoice;
    }
}
