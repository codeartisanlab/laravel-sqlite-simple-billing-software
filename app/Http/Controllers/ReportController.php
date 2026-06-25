<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\CompanySetting;
use App\Services\ReportService;
use App\Support\FinancialYear;
use App\Support\PaginatesCollections;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ReportController extends Controller
{
    public function index()
    {
        return view('reports.index');
    }

    public function partyWise(Request $request, ReportService $reports)
    {
        [$from, $to] = $this->resolveDateRange($request);
        $clientId = $request->integer('client_id') ?: null;
        $search = $request->get('search');

        $rows = $reports->partyWise($from, $to, $clientId);
        $clients = $reports->clientsForFilter();
        $selectedClient = $clientId ? Client::find($clientId) : null;
        $partyStats = $clientId ? $reports->partyStats($clientId) : null;
        $partyDetail = ($clientId && $rows->isNotEmpty()) ? $rows->first() : null;

        if ($request->get('export') === 'json') {
            return response()->json($rows, 200, [
                'Content-Disposition' => 'attachment; filename="party-ledger-report.json"',
            ]);
        }

        $filteredRows = $this->filterPartyRows($rows, $search, (bool) $clientId);
        $paginatedRows = PaginatesCollections::paginate($filteredRows, $request, 15);

        $partyInvoices = null;
        if ($partyDetail) {
            $invoices = collect($partyDetail['invoices']);
            if ($search = trim((string) $search)) {
                $needle = Str::lower($search);
                $invoices = $invoices->filter(
                    fn ($invoice) => Str::contains(Str::lower($invoice->invoice_no), $needle)
                );
            }
            $partyInvoices = PaginatesCollections::paginate($invoices, $request, 15, 'invoice_page');
        }

        return view('reports.party-wise', compact(
            'paginatedRows',
            'partyInvoices',
            'clients',
            'from',
            'to',
            'clientId',
            'selectedClient',
            'partyStats',
            'partyDetail',
            'search',
        ));
    }

    public function sales(Request $request, ReportService $reports)
    {
        [$from, $to] = $this->resolveDateRange($request);
        $search = $request->get('search');

        $rows = $reports->salesByDate($from, $to);

        if ($request->get('export') === 'json') {
            return response()->json($rows, 200, [
                'Content-Disposition' => 'attachment; filename="sales-report.json"',
            ]);
        }

        $filteredRows = $this->filterSalesRows($rows, $search);
        $paginatedRows = PaginatesCollections::paginate($filteredRows, $request, 15);

        return view('reports.sales', compact('paginatedRows', 'from', 'to', 'search'));
    }

    public function financialYear(Request $request, ReportService $reports)
    {
        $fy = $request->get('fy', CompanySetting::current()->financial_year);
        $fyOptions = FinancialYear::options();
        $report = $reports->financialYear($fy);

        if ($request->get('export') === 'json') {
            return response()->json($report, 200, [
                'Content-Disposition' => 'attachment; filename="financial-year-report.json"',
            ]);
        }

        return view('reports.financial-year', compact('report', 'fy', 'fyOptions'));
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function resolveDateRange(Request $request): array
    {
        return [
            $request->get('from') ?: now()->startOfMonth()->toDateString(),
            $request->get('to') ?: now()->toDateString(),
        ];
    }

    private function filterPartyRows($rows, ?string $search, bool $clientSelected)
    {
        if ($clientSelected || ! ($search = trim((string) $search))) {
            return $rows;
        }

        $needle = Str::lower($search);

        return $rows->filter(
            fn (array $row) => Str::contains(Str::lower($row['client_name']), $needle)
        )->values();
    }

    private function filterSalesRows($rows, ?string $search)
    {
        if (! ($search = trim((string) $search))) {
            return $rows;
        }

        $needle = Str::lower($search);

        return $rows->filter(function (array $row) use ($needle) {
            $formatted = Str::lower(Carbon::parse($row['date'])->format('d M Y'));

            return Str::contains(Str::lower($row['date']), $needle)
                || Str::contains($formatted, $needle);
        })->values();
    }
}
