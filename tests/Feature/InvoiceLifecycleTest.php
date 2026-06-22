<?php

namespace Tests\Feature;

use App\Enums\InvoiceStatus;
use App\Http\Controllers\InvoiceController;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class InvoiceLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_store_creates_draft_invoice(): void
    {
        $request = Request::create('/invoices', 'POST', [
            'invoice_no' => 'CAL/25-26/201',
            'invoice_date' => '2026-06-20',
            'invoice_type' => 'tax_invoice',
            'client_name' => 'Lifecycle Client',
            'client_state' => 'Punjab',
            'items' => [
                ['description' => 'Services', 'amount' => 1000],
            ],
        ]);
        $request->headers->set('Accept', 'application/json');

        $response = app(InvoiceController::class)->store($request);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertDatabaseHas('invoices', [
            'invoice_no' => 'CAL/25-26/201',
            'status' => InvoiceStatus::Draft->value,
        ]);
    }

    public function test_store_returns_json_for_ajax_without_accept_header(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->post(route('invoices.store'), [
                'invoice_no' => 'CAL/25-26/202',
                'invoice_date' => '2026-06-20',
                'invoice_type' => 'tax_invoice',
                'client_name' => 'Ajax Client',
                'client_state' => 'Punjab',
                'items' => [
                    ['description' => 'Services', 'amount' => 1000],
                ],
            ], [
                'HTTP_X-Requested-With' => 'XMLHttpRequest',
            ]);

        $response->assertOk()
            ->assertJson([
                'message' => 'Invoice saved as draft.',
            ])
            ->assertJsonStructure(['invoice_id', 'redirect_url']);
    }

    public function test_draft_invoice_can_be_updated(): void
    {
        $user = User::factory()->create();
        $invoice = $this->createInvoice(InvoiceStatus::Draft, 1000);

        $this->actingAs($user)
            ->put(route('invoices.update', $invoice), [
                'invoice_no' => $invoice->invoice_no,
                'invoice_date' => '2026-06-20',
                'invoice_type' => 'tax_invoice',
                'client_name' => 'Updated Client',
                'client_state' => 'Punjab',
                'items' => [
                    ['description' => 'Updated services', 'amount' => 2000],
                ],
            ])
            ->assertRedirect(route('invoices.show', $invoice));

        $invoice->refresh();
        $this->assertSame('Updated Client', $invoice->client_name);
        $this->assertSame(2000.0, (float) $invoice->usd_amount);
    }

    public function test_sent_invoice_cannot_have_amounts_updated(): void
    {
        $invoice = $this->createInvoice(InvoiceStatus::Sent, 1000);

        $this->expectException(ValidationException::class);

        $invoice->update(['usd_amount' => 5000]);
    }

    public function test_send_transitions_draft_to_sent(): void
    {
        $user = User::factory()->create();
        $invoice = $this->createInvoice(InvoiceStatus::Draft, 1000);

        $this->actingAs($user)
            ->post(route('invoices.send', $invoice))
            ->assertRedirect(route('invoices.show', $invoice));

        $this->assertSame(InvoiceStatus::Sent, $invoice->fresh()->status);
    }

    public function test_mark_paid_transitions_sent_to_paid(): void
    {
        $user = User::factory()->create();
        $invoice = $this->createInvoice(InvoiceStatus::Sent, 1000);

        $this->actingAs($user)
            ->post(route('invoices.mark-paid', $invoice))
            ->assertRedirect(route('invoices.show', $invoice));

        $this->assertSame(InvoiceStatus::Paid, $invoice->fresh()->status);
    }

    public function test_void_only_works_for_drafts(): void
    {
        $user = User::factory()->create();
        $invoice = $this->createInvoice(InvoiceStatus::Draft, 1000);

        $this->actingAs($user)
            ->post(route('invoices.void', $invoice))
            ->assertRedirect(route('invoices.index'));

        $this->assertSame(InvoiceStatus::Voided, $invoice->fresh()->status);
    }

    private function createInvoice(InvoiceStatus $status, float $amount): Invoice
    {
        $invoice = Invoice::create([
            'invoice_no' => 'CAL/25-26/'.random_int(300, 399),
            'invoice_date' => '2026-06-20',
            'invoice_type' => 'tax_invoice',
            'status' => $status,
            'client_name' => 'Test Client',
            'client_state' => 'Punjab',
            'usd_amount' => $amount,
            'taxable_amount' => $amount,
            'grand_total' => $amount,
            'exchange_rate' => 1,
            'is_local' => true,
            'apply_gst' => false,
            'tax_type' => 'NONE',
        ]);

        $invoice->items()->create([
            'description' => 'Services',
            'amount' => $amount,
            'sort_order' => 0,
        ]);

        return $invoice;
    }
}
