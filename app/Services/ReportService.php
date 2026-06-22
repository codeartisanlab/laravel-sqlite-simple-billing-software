<?php

namespace App\Services;

use App\Enums\AdjustmentNoteStatus;
use App\Models\Client;
use App\Models\CreditNote;
use App\Models\DebitNote;
use App\Models\Invoice;
use App\Support\FinancialYear;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class ReportService
{
    public function baseQuery(?string $from = null, ?string $to = null, ?int $clientId = null): Builder
    {
        $query = Invoice::query()
            ->excludingDraftAndVoided()
            ->with(['client', 'items']);

        if ($from) {
            $query->whereDate('invoice_date', '>=', $from);
        }

        if ($to) {
            $query->whereDate('invoice_date', '<=', $to);
        }

        if ($clientId) {
            $query->where('client_id', $clientId);
        }

        return $query;
    }

    public function partyWise(?string $from = null, ?string $to = null, ?int $clientId = null): Collection
    {
        $balanceService = new CustomerBalanceService();

        return $this->baseQuery($from, $to, $clientId)
            ->orderBy('client_name')
            ->get()
            ->groupBy(fn ($invoice) => $invoice->client_id ?: $invoice->client_name)
            ->map(function ($invoices, $key) use ($from, $to, $balanceService) {
                $first = $invoices->first();
                $clientIdValue = $first->client_id;

                $creditNotes = $this->creditNotesForClient($clientIdValue, $from, $to);
                $debitNotes = $this->debitNotesForClient($clientIdValue, $from, $to);

                $taxable = $invoices->sum(fn ($inv) => (float) ($inv->taxable_amount ?? $inv->usd_amount));
                $cgst = $invoices->sum(fn ($inv) => (float) $inv->cgst_amount);
                $sgst = $invoices->sum(fn ($inv) => (float) $inv->sgst_amount);
                $igst = $invoices->sum(fn ($inv) => (float) $inv->igst_amount);
                $grand = $invoices->sum(fn ($inv) => (float) ($inv->grand_total ?? $inv->usd_amount));
                $creditTotal = $creditNotes->sum(fn ($note) => (float) $note->grand_total);
                $debitTotal = $debitNotes->sum(fn ($note) => (float) $note->grand_total);

                return [
                    'client_id' => $clientIdValue,
                    'client_name' => $first->client_name,
                    'invoice_count' => $invoices->count(),
                    'taxable_amount' => round($taxable, 2),
                    'cgst' => round($cgst, 2),
                    'sgst' => round($sgst, 2),
                    'igst' => round($igst, 2),
                    'grand_total' => round($grand, 2),
                    'credit_notes' => round($creditTotal, 2),
                    'debit_notes' => round($debitTotal, 2),
                    'period_net_balance' => round($grand - $creditTotal + $debitTotal, 2),
                    'net_balance' => $clientIdValue
                        ? $balanceService->forClient($clientIdValue)
                        : round($grand - $creditTotal + $debitTotal, 2),
                    'invoices' => $invoices,
                    'credit_note_records' => $creditNotes,
                    'debit_note_records' => $debitNotes,
                ];
            })
            ->values();
    }

    public function salesByDate(?string $from = null, ?string $to = null): Collection
    {
        return $this->baseQuery($from, $to)
            ->orderBy('invoice_date')
            ->get()
            ->groupBy(fn ($invoice) => $invoice->invoice_date->format('Y-m-d'))
            ->map(function ($invoices, $date) {
                return [
                    'date' => $date,
                    'invoice_count' => $invoices->count(),
                    'taxable_amount' => round($invoices->sum(fn ($inv) => (float) ($inv->taxable_amount ?? $inv->usd_amount)), 2),
                    'total_tax' => round($invoices->sum(fn ($inv) => (float) $inv->cgst_amount + (float) $inv->sgst_amount + (float) $inv->igst_amount), 2),
                    'grand_total' => round($invoices->sum(fn ($inv) => (float) ($inv->grand_total ?? $inv->usd_amount)), 2),
                ];
            })
            ->values();
    }

    public function financialYear(string $fy): array
    {
        $range = FinancialYear::parse($fy);

        $invoices = $this->baseQuery(
            $range['start']->toDateString(),
            $range['end']->toDateString()
        )->get();

        $local = $invoices->where('is_local', true);
        $export = $invoices->where('is_local', false);

        return [
            'fy' => $fy,
            'range' => $range,
            'totals' => [
                'invoice_count' => $invoices->count(),
                'taxable_amount' => round($invoices->sum(fn ($inv) => (float) ($inv->taxable_amount ?? $inv->usd_amount)), 2),
                'cgst' => round($invoices->sum(fn ($inv) => (float) $inv->cgst_amount), 2),
                'sgst' => round($invoices->sum(fn ($inv) => (float) $inv->sgst_amount), 2),
                'igst' => round($invoices->sum(fn ($inv) => (float) $inv->igst_amount), 2),
                'grand_total' => round($invoices->sum(fn ($inv) => (float) ($inv->grand_total ?? $inv->usd_amount)), 2),
            ],
            'local' => [
                'invoice_count' => $local->count(),
                'grand_total' => round($local->sum(fn ($inv) => (float) ($inv->grand_total ?? $inv->usd_amount)), 2),
            ],
            'export' => [
                'invoice_count' => $export->count(),
                'usd_total' => round($export->sum(fn ($inv) => (float) $inv->usd_amount), 2),
                'inr_total' => round($export->sum(fn ($inv) => (float) $inv->usd_amount * (float) $inv->exchange_rate), 2),
            ],
            'invoices' => $invoices,
        ];
    }

    public function clientsForFilter(): Collection
    {
        return Client::orderBy('name')->get(['id', 'name']);
    }

    public function partyStats(int $clientId): array
    {
        $balanceService = new CustomerBalanceService();

        $counts = Invoice::query()
            ->where('client_id', $clientId)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return [
            'total_invoices' => (int) $counts->sum(),
            'sent_invoices' => (int) ($counts['sent'] ?? 0),
            'paid_invoices' => (int) ($counts['paid'] ?? 0),
            'draft_invoices' => (int) ($counts['draft'] ?? 0),
            'voided_invoices' => (int) ($counts['voided'] ?? 0),
            'overall_balance' => $balanceService->forClient($clientId),
        ];
    }

    private function creditNotesForClient(?int $clientId, ?string $from, ?string $to): Collection
    {
        if (! $clientId) {
            return collect();
        }

        $query = CreditNote::query()
            ->with('invoice')
            ->where('client_id', $clientId)
            ->where('status', AdjustmentNoteStatus::Active);

        if ($from) {
            $query->whereDate('note_date', '>=', $from);
        }

        if ($to) {
            $query->whereDate('note_date', '<=', $to);
        }

        return $query->get();
    }

    private function debitNotesForClient(?int $clientId, ?string $from, ?string $to): Collection
    {
        if (! $clientId) {
            return collect();
        }

        $query = DebitNote::query()
            ->with('invoice')
            ->where('client_id', $clientId)
            ->where('status', AdjustmentNoteStatus::Active);

        if ($from) {
            $query->whereDate('note_date', '>=', $from);
        }

        if ($to) {
            $query->whereDate('note_date', '<=', $to);
        }

        return $query->get();
    }
}
