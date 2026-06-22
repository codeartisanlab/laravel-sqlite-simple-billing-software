<?php

namespace App\Services;

use App\Models\Client;
use App\Models\CompanySetting;
use App\Models\CreditNote;
use App\Models\CreditNoteItem;
use App\Models\DebitNote;
use App\Models\DebitNoteItem;
use App\Models\Invoice;
use App\Models\InvoiceItem;

class DataExportService
{
    public function export(): array
    {
        $settings = CompanySetting::current();

        return [
            'version' => '1.1',
            'exported_at' => now()->toIso8601String(),
            'company_settings' => $settings->toArray(),
            'clients' => Client::query()->orderBy('id')->get()->toArray(),
            'invoices' => Invoice::query()->orderBy('id')->get()->toArray(),
            'invoice_items' => InvoiceItem::query()->orderBy('id')->get()->toArray(),
            'credit_notes' => CreditNote::query()->orderBy('id')->get()->toArray(),
            'credit_note_items' => CreditNoteItem::query()->orderBy('id')->get()->toArray(),
            'debit_notes' => DebitNote::query()->orderBy('id')->get()->toArray(),
            'debit_note_items' => DebitNoteItem::query()->orderBy('id')->get()->toArray(),
        ];
    }
}
