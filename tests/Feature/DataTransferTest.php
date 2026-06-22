<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\CompanySetting;
use App\Models\Invoice;
use App\Models\User;
use App\Services\DataExportService;
use App\Services\DataImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DataTransferTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_exports_and_imports_json_backup(): void
    {
        CompanySetting::current()->update(['company_name' => 'Export Co']);

        $client = Client::create([
            'name' => 'Backup Client',
            'state' => 'Foreign',
        ]);

        $invoice = Invoice::create([
            'client_id' => $client->id,
            'invoice_no' => 'CAL/25-26/900',
            'invoice_date' => '2026-04-04',
            'invoice_type' => 'tax_invoice',
            'status' => 'sent',
            'client_name' => 'Backup Client',
            'usd_amount' => 1500,
            'taxable_amount' => 1500,
            'grand_total' => 1500,
            'exchange_rate' => 83,
            'client_state' => 'Foreign',
            'is_local' => false,
            'apply_gst' => false,
            'tax_type' => 'NONE',
        ]);

        $invoice->items()->create([
            'description' => 'Consulting',
            'amount' => 1500,
            'sort_order' => 0,
        ]);

        $json = json_encode(app(DataExportService::class)->export());

        Invoice::query()->delete();
        Client::query()->delete();

        $summary = app(DataImportService::class)->import($json, true);

        $this->assertStringContainsString('Import complete', $summary['message']);
        $this->assertDatabaseHas('clients', ['name' => 'Backup Client']);
        $this->assertDatabaseHas('invoices', ['invoice_no' => 'CAL/25-26/900']);
        $this->assertDatabaseHas('company_settings', ['company_name' => 'Export Co']);
    }

    public function test_settings_export_route_requires_auth(): void
    {
        $this->get(route('settings.export'))->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_export_backup(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('settings.export'))
            ->assertOk()
            ->assertJsonStructure([
                'version',
                'company_settings',
                'clients',
                'invoices',
                'invoice_items',
                'credit_notes',
                'credit_note_items',
                'debit_notes',
                'debit_note_items',
            ]);
    }
}
