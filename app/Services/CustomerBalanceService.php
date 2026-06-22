<?php

namespace App\Services;

use App\Enums\AdjustmentNoteStatus;
use App\Enums\InvoiceStatus;
use App\Models\Client;
use App\Models\CreditNote;
use App\Models\DebitNote;
use App\Models\Invoice;

class CustomerBalanceService
{
    public function forClient(int $clientId): float
    {
        $invoiceTotal = (float) Invoice::query()
            ->where('client_id', $clientId)
            ->whereIn('status', [InvoiceStatus::Sent, InvoiceStatus::Paid])
            ->sum('grand_total');

        $creditTotal = (float) CreditNote::query()
            ->where('client_id', $clientId)
            ->where('status', AdjustmentNoteStatus::Active)
            ->sum('grand_total');

        $debitTotal = (float) DebitNote::query()
            ->where('client_id', $clientId)
            ->where('status', AdjustmentNoteStatus::Active)
            ->sum('grand_total');

        return round($invoiceTotal - $creditTotal + $debitTotal, 2);
    }

    public function forClientModel(Client $client): float
    {
        return $this->forClient($client->id);
    }

    public function forInvoice(Invoice $invoice): float
    {
        if (! $invoice->client_id) {
            return $invoice->status->isActiveForBalance()
                ? round($invoice->display_total - $invoice->creditedTotal() + $invoice->debitedTotal(), 2)
                : 0.0;
        }

        return $this->forClient($invoice->client_id);
    }
}
