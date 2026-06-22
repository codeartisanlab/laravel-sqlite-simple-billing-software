<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\CompanySetting;
use App\Services\ReportService;
use App\Support\FinancialYear;
use Illuminate\Http\Request;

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

        return view('reports.party-wise', compact(
            'rows',
            'clients',
            'from',
            'to',
            'clientId',
            'selectedClient',
            'partyStats',
            'partyDetail',
        ));
    }

    public function sales(Request $request, ReportService $reports)
    {
        [$from, $to] = $this->resolveDateRange($request);

        $rows = $reports->salesByDate($from, $to);

        if ($request->get('export') === 'json') {
            return response()->json($rows, 200, [
                'Content-Disposition' => 'attachment; filename="sales-report.json"',
            ]);
        }

        return view('reports.sales', compact('rows', 'from', 'to'));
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
}
