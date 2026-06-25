<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Invoice;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $selectedMonth = $request->get('month');
        $search = $request->get('search');

        $invoiceQuery = Invoice::query()
            ->excludingDraftAndVoided()
            ->search($search);

        if ($selectedMonth) {
            $invoiceQuery->where('invoice_date', 'like', $selectedMonth.'%');
        }

        $invoices = (clone $invoiceQuery)
            ->with('items')
            ->orderByDesc('invoice_date')
            ->paginate(8)
            ->withQueryString();

        $stats = [
            'total_invoices' => (clone $invoiceQuery)->count(),
            'total_clients' => Client::count(),
            'total_revenue_usd' => (clone $invoiceQuery)->where('is_local', false)->sum('usd_amount'),
            'total_revenue_inr' => (clone $invoiceQuery)->where('is_local', true)->sum('usd_amount'),
        ];

        return view('dashboard.index', compact('invoices', 'selectedMonth', 'search', 'stats'));
    }
}
