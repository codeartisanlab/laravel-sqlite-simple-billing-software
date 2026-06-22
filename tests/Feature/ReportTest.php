<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_party_wise_report_filters_by_date_range(): void
    {
        $user = User::factory()->create();
        $client = Client::create(['name' => 'Report Client', 'state' => 'Punjab']);

        Invoice::create([
            'client_id' => $client->id,
            'invoice_no' => 'CAL/25-26/801',
            'invoice_date' => '2026-04-10',
            'invoice_type' => 'tax_invoice',
            'status' => 'sent',
            'client_name' => 'Report Client',
            'usd_amount' => 1000,
            'taxable_amount' => 1000,
            'cgst_amount' => 90,
            'sgst_amount' => 90,
            'igst_amount' => 0,
            'grand_total' => 1180,
            'exchange_rate' => 1,
            'client_state' => 'Punjab',
            'is_local' => true,
            'apply_gst' => true,
            'tax_type' => 'CGST_SGST',
        ]);

        Invoice::create([
            'client_id' => $client->id,
            'invoice_no' => 'CAL/25-26/802',
            'invoice_date' => '2026-05-10',
            'invoice_type' => 'tax_invoice',
            'status' => 'sent',
            'client_name' => 'Report Client',
            'usd_amount' => 500,
            'taxable_amount' => 500,
            'grand_total' => 500,
            'exchange_rate' => 1,
            'client_state' => 'Punjab',
            'is_local' => true,
            'apply_gst' => false,
            'tax_type' => 'NONE',
        ]);

        $this->actingAs($user)
            ->get(route('reports.party-wise', [
                'from' => '2026-04-01',
                'to' => '2026-04-30',
            ]))
            ->assertOk()
            ->assertSee('Report Client')
            ->assertDontSee('CAL/25-26/802');
    }

    public function test_financial_year_report_page_loads(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('reports.financial-year', ['fy' => '2025-26']))
            ->assertOk()
            ->assertSee('Financial Year Report');
    }

    public function test_sales_report_shows_date_range_filters_by_default(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('reports.sales'))
            ->assertOk()
            ->assertSee('name="from"', false)
            ->assertSee('name="to"', false)
            ->assertSee(now()->startOfMonth()->toDateString(), false)
            ->assertSee(now()->toDateString(), false);
    }

    public function test_party_ledger_report_shows_date_range_filters_by_default(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('reports.party-wise'))
            ->assertOk()
            ->assertSee('Party Ledger')
            ->assertSee('name="from"', false)
            ->assertSee('name="to"', false);
    }

    public function test_party_ledger_shows_single_party_invoice_count_and_balance(): void
    {
        $user = User::factory()->create();
        $client = Client::create(['name' => 'Ledger Client', 'state' => 'Punjab']);

        Invoice::create([
            'client_id' => $client->id,
            'invoice_no' => 'CAL/25-26/901',
            'invoice_date' => '2026-06-10',
            'invoice_type' => 'tax_invoice',
            'status' => 'sent',
            'client_name' => 'Ledger Client',
            'usd_amount' => 5000,
            'taxable_amount' => 5000,
            'grand_total' => 5000,
            'exchange_rate' => 1,
            'client_state' => 'Punjab',
            'is_local' => true,
            'apply_gst' => false,
            'tax_type' => 'NONE',
        ]);

        Invoice::create([
            'client_id' => $client->id,
            'invoice_no' => 'CAL/25-26/902',
            'invoice_date' => '2026-06-12',
            'invoice_type' => 'tax_invoice',
            'status' => 'draft',
            'client_name' => 'Ledger Client',
            'usd_amount' => 1000,
            'taxable_amount' => 1000,
            'grand_total' => 1000,
            'exchange_rate' => 1,
            'client_state' => 'Punjab',
            'is_local' => true,
            'apply_gst' => false,
            'tax_type' => 'NONE',
        ]);

        $this->actingAs($user)
            ->get(route('reports.party-wise', [
                'client_id' => $client->id,
                'from' => '2026-06-01',
                'to' => '2026-06-30',
            ]))
            ->assertOk()
            ->assertSee('Total invoices')
            ->assertSee('Overall balance')
            ->assertSee('CAL/25-26/901')
            ->assertSee('₹5,000.00');
    }
}
