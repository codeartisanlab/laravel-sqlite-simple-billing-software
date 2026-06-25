<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListPaginationTest extends TestCase
{
    use RefreshDatabase;

    public function test_invoices_index_paginates_results(): void
    {
        $user = User::factory()->create();

        for ($i = 1; $i <= 20; $i++) {
            $this->createInvoice([
                'invoice_no' => 'CAL/25-26/'.str_pad((string) $i, 3, '0', STR_PAD_LEFT),
                'client_name' => "Client {$i}",
            ]);
        }

        $this->actingAs($user)
            ->get(route('invoices.index'))
            ->assertOk()
            ->assertSee('CAL/25-26/001')
            ->assertSee('CAL/25-26/015')
            ->assertDontSee('CAL/25-26/016');

        $this->actingAs($user)
            ->get(route('invoices.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('CAL/25-26/016')
            ->assertDontSee('CAL/25-26/001');
    }

    public function test_invoices_index_search_filters_by_invoice_number_and_client_name(): void
    {
        $user = User::factory()->create();

        $this->createInvoice([
            'invoice_no' => 'CAL/25-26/ALPHA',
            'client_name' => 'Alpha Corp',
        ]);
        $this->createInvoice([
            'invoice_no' => 'CAL/25-26/BETA',
            'client_name' => 'Beta Industries',
        ]);

        $this->actingAs($user)
            ->get(route('invoices.index', ['search' => 'ALPHA']))
            ->assertOk()
            ->assertSee('CAL/25-26/ALPHA')
            ->assertDontSee('CAL/25-26/BETA');

        $this->actingAs($user)
            ->get(route('invoices.index', ['search' => 'Beta']))
            ->assertOk()
            ->assertSee('Beta Industries')
            ->assertDontSee('Alpha Corp');
    }

    public function test_invoices_index_combines_month_status_and_search_filters(): void
    {
        $user = User::factory()->create();

        $this->createInvoice([
            'invoice_no' => 'CAL/25-26/100',
            'client_name' => 'Match Client',
            'invoice_date' => '2026-04-15',
            'status' => 'sent',
        ]);
        $this->createInvoice([
            'invoice_no' => 'CAL/25-26/101',
            'client_name' => 'Match Client',
            'invoice_date' => '2026-05-15',
            'status' => 'sent',
        ]);

        $this->actingAs($user)
            ->get(route('invoices.index', [
                'month' => '2026-04',
                'status' => 'sent',
                'search' => 'Match',
            ]))
            ->assertOk()
            ->assertSee('CAL/25-26/100')
            ->assertDontSee('CAL/25-26/101');
    }

    public function test_dashboard_paginates_recent_invoices(): void
    {
        $user = User::factory()->create();

        for ($i = 1; $i <= 12; $i++) {
            $this->createInvoice([
                'invoice_no' => 'CAL/25-26/D'.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'status' => 'sent',
            ]);
        }

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('CAL/25-26/D01')
            ->assertSee('CAL/25-26/D08')
            ->assertDontSee('CAL/25-26/D09');

        $this->actingAs($user)
            ->get(route('dashboard', ['page' => 2]))
            ->assertOk()
            ->assertSee('CAL/25-26/D09')
            ->assertDontSee('CAL/25-26/D01');
    }

    public function test_dashboard_search_filters_recent_invoices(): void
    {
        $user = User::factory()->create();

        $this->createInvoice([
            'invoice_no' => 'CAL/25-26/DASH-A',
            'client_name' => 'Dashboard Alpha',
            'status' => 'sent',
        ]);
        $this->createInvoice([
            'invoice_no' => 'CAL/25-26/DASH-B',
            'client_name' => 'Dashboard Beta',
            'status' => 'sent',
        ]);

        $this->actingAs($user)
            ->get(route('dashboard', ['search' => 'Alpha']))
            ->assertOk()
            ->assertSee('Dashboard Alpha')
            ->assertDontSee('Dashboard Beta');
    }

    public function test_party_ledger_summary_paginates_and_searches_clients(): void
    {
        $user = User::factory()->create();

        for ($i = 1; $i <= 16; $i++) {
            $client = Client::create([
                'name' => "Party Client {$i}",
                'state' => 'Punjab',
            ]);

            $this->createInvoice([
                'client_id' => $client->id,
                'invoice_no' => 'CAL/25-26/P'.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'client_name' => $client->name,
                'status' => 'sent',
            ]);
        }

        $response = $this->actingAs($user)
            ->get(route('reports.party-wise', [
                'from' => '2026-01-01',
                'to' => '2026-12-31',
            ]));

        $response->assertOk()
            ->assertSee('Party Client 1')
            ->assertSee('Party Client 15')
            ->assertSee('Showing 1–15 of 16')
            ->assertSee('page=2', false);

        $this->actingAs($user)
            ->get(route('reports.party-wise', [
                'from' => '2026-01-01',
                'to' => '2026-12-31',
                'search' => 'Party Client 16',
            ]))
            ->assertOk()
            ->assertSee('Showing 1–1 of 1')
            ->assertSee('Party Client 16');
    }

    public function test_party_ledger_drill_down_paginates_invoices(): void
    {
        $user = User::factory()->create();
        $client = Client::create(['name' => 'Drill Client', 'state' => 'Punjab']);

        for ($i = 1; $i <= 16; $i++) {
            $this->createInvoice([
                'client_id' => $client->id,
                'invoice_no' => 'CAL/25-26/I'.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'client_name' => $client->name,
                'status' => 'sent',
            ]);
        }

        $this->actingAs($user)
            ->get(route('reports.party-wise', [
                'client_id' => $client->id,
                'from' => '2026-01-01',
                'to' => '2026-12-31',
            ]))
            ->assertOk()
            ->assertSee('CAL/25-26/I01')
            ->assertSee('CAL/25-26/I15')
            ->assertDontSee('CAL/25-26/I16');

        $this->actingAs($user)
            ->get(route('reports.party-wise', [
                'client_id' => $client->id,
                'from' => '2026-01-01',
                'to' => '2026-12-31',
                'invoice_page' => 2,
            ]))
            ->assertOk()
            ->assertSee('CAL/25-26/I16')
            ->assertDontSee('CAL/25-26/I01');
    }

    public function test_sales_report_paginates_and_json_export_returns_full_dataset(): void
    {
        $user = User::factory()->create();
        $client = Client::create(['name' => 'Sales Client', 'state' => 'Punjab']);

        for ($day = 1; $day <= 16; $day++) {
            $this->createInvoice([
                'client_id' => $client->id,
                'invoice_no' => 'CAL/25-26/S'.str_pad((string) $day, 2, '0', STR_PAD_LEFT),
                'client_name' => $client->name,
                'invoice_date' => sprintf('2026-06-%02d', $day),
                'status' => 'sent',
            ]);
        }

        $this->actingAs($user)
            ->get(route('reports.sales', [
                'from' => '2026-06-01',
                'to' => '2026-06-30',
            ]))
            ->assertOk()
            ->assertSee('01 Jun 2026')
            ->assertSee('15 Jun 2026')
            ->assertDontSee('16 Jun 2026');

        $jsonResponse = $this->actingAs($user)
            ->get(route('reports.sales', [
                'from' => '2026-06-01',
                'to' => '2026-06-30',
                'export' => 'json',
            ]));

        $jsonResponse->assertOk();
        $this->assertCount(16, $jsonResponse->json());
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createInvoice(array $overrides = []): Invoice
    {
        return Invoice::create(array_merge([
            'invoice_no' => 'CAL/25-26/001',
            'invoice_date' => '2026-06-10',
            'invoice_type' => 'tax_invoice',
            'status' => 'draft',
            'client_name' => 'Test Client',
            'usd_amount' => 1000,
            'taxable_amount' => 1000,
            'cgst_amount' => 0,
            'sgst_amount' => 0,
            'igst_amount' => 0,
            'grand_total' => 1000,
            'exchange_rate' => 1,
            'client_state' => 'Punjab',
            'is_local' => true,
            'apply_gst' => false,
            'tax_type' => 'NONE',
        ], $overrides));
    }
}
