<?php

namespace Tests\Feature;

use App\Enums\InvoiceLayout;
use App\Models\CompanySetting;
use App\Models\Invoice;
use App\Models\User;
use App\Services\DataExportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoiceLayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_settings_saves_invoice_layout(): void
    {
        $user = User::factory()->create();
        CompanySetting::current();

        $this->actingAs($user)
            ->put(route('settings.update'), $this->settingsPayload(['invoice_layout' => 'modern']))
            ->assertRedirect(route('settings.edit'));

        $this->assertSame('modern', CompanySetting::current()->fresh()->invoice_layout);
    }

    public function test_show_page_renders_layout_marker(): void
    {
        $user = User::factory()->create();
        $settings = CompanySetting::current();
        $settings->update(['invoice_layout' => 'modern']);

        $invoice = $this->createSentInvoice();

        $this->actingAs($user)
            ->get(route('invoices.show', ['invoice' => $invoice, 'layout' => 'modern']))
            ->assertOk()
            ->assertSee('data-invoice-layout="modern"', false)
            ->assertSee('Modern layout preview');
    }

    public function test_invalid_layout_query_falls_back_to_company_default(): void
    {
        $user = User::factory()->create();
        $settings = CompanySetting::current();
        $settings->update(['invoice_layout' => 'minimal']);

        $invoice = $this->createSentInvoice();

        $this->actingAs($user)
            ->get(route('invoices.show', ['invoice' => $invoice, 'layout' => 'invalid-layout']))
            ->assertOk()
            ->assertSee('data-invoice-layout="minimal"', false);
    }

    public function test_pdf_download_uses_each_company_layout(): void
    {
        $user = User::factory()->create();
        $settings = CompanySetting::current();
        $invoice = $this->createSentInvoice();

        foreach (InvoiceLayout::cases() as $layout) {
            $settings->update(['invoice_layout' => $layout->value]);

            $this->actingAs($user)
                ->get(route('invoice.pdf', $invoice->id))
                ->assertOk()
                ->assertHeader('content-type', 'application/pdf');
        }
    }

    public function test_backup_export_includes_invoice_layout(): void
    {
        CompanySetting::current()->update(['invoice_layout' => 'modern']);

        $payload = app(DataExportService::class)->export();

        $this->assertSame('modern', $payload['company_settings']['invoice_layout']);
    }

    public function test_draft_invoice_show_renders_document_preview(): void
    {
        $user = User::factory()->create();
        CompanySetting::current();

        $invoice = Invoice::create([
            'invoice_no' => 'CAL/25-26/DRAFT',
            'invoice_date' => '2026-06-10',
            'invoice_type' => 'tax_invoice',
            'status' => 'draft',
            'client_name' => 'Draft Client',
            'usd_amount' => 1000,
            'taxable_amount' => 1000,
            'grand_total' => 1000,
            'exchange_rate' => 1,
            'client_state' => 'Foreign',
            'is_local' => false,
            'apply_gst' => false,
            'tax_type' => 'NONE',
        ]);

        $this->actingAs($user)
            ->get(route('invoices.show', $invoice))
            ->assertOk()
            ->assertSee('data-invoice-layout="classic"', false)
            ->assertSee('PAYMENT INSTRUCTIONS')
            ->assertSee('Apply Classic layout');
    }

    public function test_store_persists_custom_invoice_layout(): void
    {
        CompanySetting::current()->update(['invoice_layout' => 'classic']);

        $request = $this->invoiceStorePayload([
            'use_company_layout' => '0',
            'invoice_layout' => 'modern',
        ]);

        app(\App\Http\Controllers\InvoiceController::class)->store($request);

        $invoice = Invoice::where('invoice_no', 'CAL/25-26/101')->firstOrFail();
        $this->assertSame('modern', $invoice->invoice_layout);
        $this->assertSame(InvoiceLayout::Modern, $invoice->effectiveLayout());
    }

    public function test_store_with_company_default_leaves_invoice_layout_null(): void
    {
        CompanySetting::current()->update(['invoice_layout' => 'minimal']);

        $request = $this->invoiceStorePayload([
            'use_company_layout' => '1',
            'invoice_layout' => 'classic',
        ]);

        app(\App\Http\Controllers\InvoiceController::class)->store($request);

        $invoice = Invoice::where('invoice_no', 'CAL/25-26/101')->firstOrFail();
        $this->assertNull($invoice->invoice_layout);
        $this->assertSame(InvoiceLayout::Minimal, $invoice->effectiveLayout());
    }

    public function test_store_can_save_layout_as_company_default(): void
    {
        CompanySetting::current()->update(['invoice_layout' => 'classic']);

        $request = $this->invoiceStorePayload([
            'use_company_layout' => '0',
            'invoice_layout' => 'modern',
            'save_layout_as_default' => '1',
        ]);

        app(\App\Http\Controllers\InvoiceController::class)->store($request);

        $this->assertSame('modern', CompanySetting::current()->fresh()->invoice_layout);
    }

    public function test_settings_layout_preview_renders_selected_layout(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('settings.layout-preview', ['layout' => 'modern']))
            ->assertOk()
            ->assertSee('data-invoice-layout="modern"', false);
    }

    public function test_invoice_preview_endpoint_renders_layout_from_payload(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('invoices.preview'), [
                'layout' => 'minimal',
                'invoice_no' => 'CAL/25-26/PREV',
                'invoice_date' => '2026-06-10',
                'invoice_type' => 'tax_invoice',
                'client_name' => 'Preview Client',
                'client_state' => 'Foreign',
                'exchange_rate' => 91.5,
                'items' => [
                    ['description' => 'Preview item', 'amount' => 1200],
                ],
            ])
            ->assertOk()
            ->assertSee('data-invoice-layout="minimal"', false)
            ->assertSee('Preview Client');
    }

    public function test_draft_apply_layout_updates_invoice(): void
    {
        $user = User::factory()->create();
        CompanySetting::current()->update(['invoice_layout' => 'classic']);

        $invoice = Invoice::create([
            'invoice_no' => 'CAL/25-26/APL01',
            'invoice_date' => '2026-06-10',
            'invoice_type' => 'tax_invoice',
            'status' => 'draft',
            'client_name' => 'Draft Client',
            'usd_amount' => 1000,
            'taxable_amount' => 1000,
            'grand_total' => 1000,
            'exchange_rate' => 1,
            'client_state' => 'Foreign',
            'is_local' => false,
            'apply_gst' => false,
            'tax_type' => 'NONE',
        ]);

        $this->actingAs($user)
            ->patch(route('invoices.apply-layout', $invoice), [
                'invoice_layout' => 'modern',
                'use_company_layout' => '0',
            ])
            ->assertRedirect(route('invoices.show', $invoice));

        $this->assertSame('modern', $invoice->fresh()->invoice_layout);
    }

    public function test_pdf_download_uses_per_invoice_layout_override(): void
    {
        $user = User::factory()->create();
        CompanySetting::current()->update(['invoice_layout' => 'classic']);

        $invoice = Invoice::create([
            'invoice_no' => 'CAL/25-26/LAY02',
            'invoice_date' => '2026-06-10',
            'invoice_type' => 'tax_invoice',
            'status' => 'sent',
            'client_name' => 'Layout Client',
            'usd_amount' => 1500,
            'taxable_amount' => 1500,
            'grand_total' => 1500,
            'exchange_rate' => 91.5,
            'client_state' => 'Foreign',
            'is_local' => false,
            'apply_gst' => false,
            'tax_type' => 'NONE',
            'invoice_layout' => 'minimal',
        ]);

        $this->actingAs($user)
            ->get(route('invoice.pdf', $invoice->id))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function invoiceStorePayload(array $overrides = []): \Illuminate\Http\Request
    {
        $request = \Illuminate\Http\Request::create('/store', 'POST', array_merge([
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
            ],
        ], $overrides));
        $request->headers->set('Accept', 'application/json');
        $request->headers->set('X-Requested-With', 'XMLHttpRequest');

        return $request;
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function settingsPayload(array $overrides = []): array
    {
        $settings = CompanySetting::current();

        return array_merge([
            'company_name' => $settings->company_name,
            'gstin' => $settings->gstin,
            'address' => $settings->address,
            'branch_name' => $settings->branch_name,
            'lut' => $settings->lut,
            'lut_date' => $settings->lut_date,
            'lut_fy' => $settings->lut_fy,
            'bank_name' => $settings->bank_name,
            'bank_branch' => $settings->bank_branch,
            'account_no' => $settings->account_no,
            'ifsc' => $settings->ifsc,
            'swift' => $settings->swift,
            'upi' => $settings->upi,
            'beneficiary' => $settings->beneficiary,
            'invoice_prefix' => $settings->invoice_prefix,
            'financial_year' => $settings->financial_year,
            'default_gst_rate' => $settings->default_gst_rate,
            'invoice_layout' => $settings->invoice_layout ?? 'classic',
        ], $overrides);
    }

    private function createSentInvoice(): Invoice
    {
        return Invoice::create([
            'invoice_no' => 'CAL/25-26/LAY01',
            'invoice_date' => '2026-06-10',
            'invoice_type' => 'tax_invoice',
            'status' => 'sent',
            'client_name' => 'Layout Client',
            'usd_amount' => 1500,
            'taxable_amount' => 1500,
            'grand_total' => 1500,
            'exchange_rate' => 91.5,
            'client_state' => 'Foreign',
            'is_local' => false,
            'apply_gst' => false,
            'tax_type' => 'NONE',
        ]);
    }
}
