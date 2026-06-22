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
use Illuminate\Support\Facades\DB;

class DataImportService
{
    public function import(string $json, bool $replaceSettings = false): array
    {
        $data = json_decode($json, true);

        if (! is_array($data) || ! in_array($data['version'] ?? null, ['1.0', '1.1'], true)) {
            throw new \InvalidArgumentException('Invalid backup file format.');
        }

        $counts = [
            'clients' => 0,
            'invoices' => 0,
            'invoice_items' => 0,
            'credit_notes' => 0,
            'credit_note_items' => 0,
            'debit_notes' => 0,
            'debit_note_items' => 0,
            'settings_updated' => false,
        ];

        DB::transaction(function () use ($data, $replaceSettings, &$counts) {
            if ($replaceSettings && isset($data['company_settings'])) {
                $settings = CompanySetting::current();
                $settingsData = collect($data['company_settings'])
                    ->except(['id', 'created_at', 'updated_at'])
                    ->toArray();
                $settings->update($settingsData);
                $counts['settings_updated'] = true;
            }

            $clientMap = [];

            foreach ($data['clients'] ?? [] as $clientData) {
                $client = Client::updateOrCreate(
                    ['name' => $clientData['name']],
                    collect($clientData)->only(['contact_number', 'address', 'state', 'gstin'])->toArray()
                );
                $clientMap[$clientData['id']] = $client->id;
                $counts['clients']++;
            }

            $invoiceMap = [];

            foreach ($data['invoices'] ?? [] as $invoiceData) {
                $payload = collect($invoiceData)
                    ->except(['id', 'created_at', 'updated_at'])
                    ->toArray();

                if (isset($payload['client_id'], $clientMap[$payload['client_id']])) {
                    $payload['client_id'] = $clientMap[$payload['client_id']];
                }

                if (! isset($payload['status'])) {
                    $payload['status'] = 'sent';
                }

                $invoice = Invoice::updateOrCreate(
                    ['invoice_no' => $invoiceData['invoice_no']],
                    $payload
                );

                $invoiceMap[$invoiceData['id']] = $invoice->id;
                $counts['invoices']++;
            }

            foreach ($data['invoice_items'] ?? [] as $itemData) {
                if (! isset($invoiceMap[$itemData['invoice_id']])) {
                    continue;
                }

                InvoiceItem::updateOrCreate(
                    [
                        'invoice_id' => $invoiceMap[$itemData['invoice_id']],
                        'sort_order' => $itemData['sort_order'] ?? 0,
                    ],
                    [
                        'description' => $itemData['description'],
                        'amount' => $itemData['amount'],
                    ]
                );

                $counts['invoice_items']++;
            }

            $creditNoteMap = [];

            foreach ($data['credit_notes'] ?? [] as $noteData) {
                $payload = collect($noteData)
                    ->except(['id', 'created_at', 'updated_at'])
                    ->toArray();

                if (isset($payload['invoice_id'], $invoiceMap[$payload['invoice_id']])) {
                    $payload['invoice_id'] = $invoiceMap[$payload['invoice_id']];
                }

                if (isset($payload['client_id'], $clientMap[$payload['client_id']])) {
                    $payload['client_id'] = $clientMap[$payload['client_id']];
                }

                $note = CreditNote::updateOrCreate(
                    ['note_no' => $noteData['note_no']],
                    $payload
                );

                $creditNoteMap[$noteData['id']] = $note->id;
                $counts['credit_notes']++;
            }

            foreach ($data['credit_note_items'] ?? [] as $itemData) {
                if (! isset($creditNoteMap[$itemData['credit_note_id']])) {
                    continue;
                }

                CreditNoteItem::updateOrCreate(
                    [
                        'credit_note_id' => $creditNoteMap[$itemData['credit_note_id']],
                        'sort_order' => $itemData['sort_order'] ?? 0,
                    ],
                    [
                        'description' => $itemData['description'],
                        'amount' => $itemData['amount'],
                    ]
                );

                $counts['credit_note_items']++;
            }

            $debitNoteMap = [];

            foreach ($data['debit_notes'] ?? [] as $noteData) {
                $payload = collect($noteData)
                    ->except(['id', 'created_at', 'updated_at'])
                    ->toArray();

                if (isset($payload['invoice_id'], $invoiceMap[$payload['invoice_id']])) {
                    $payload['invoice_id'] = $invoiceMap[$payload['invoice_id']];
                }

                if (isset($payload['client_id'], $clientMap[$payload['client_id']])) {
                    $payload['client_id'] = $clientMap[$payload['client_id']];
                }

                $note = DebitNote::updateOrCreate(
                    ['note_no' => $noteData['note_no']],
                    $payload
                );

                $debitNoteMap[$noteData['id']] = $note->id;
                $counts['debit_notes']++;
            }

            foreach ($data['debit_note_items'] ?? [] as $itemData) {
                if (! isset($debitNoteMap[$itemData['debit_note_id']])) {
                    continue;
                }

                DebitNoteItem::updateOrCreate(
                    [
                        'debit_note_id' => $debitNoteMap[$itemData['debit_note_id']],
                        'sort_order' => $itemData['sort_order'] ?? 0,
                    ],
                    [
                        'description' => $itemData['description'],
                        'amount' => $itemData['amount'],
                    ]
                );

                $counts['debit_note_items']++;
            }
        });

        return [
            'message' => sprintf(
                'Import complete: %d clients, %d invoices, %d line items, %d credit notes, %d debit notes.%s',
                $counts['clients'],
                $counts['invoices'],
                $counts['invoice_items'],
                $counts['credit_notes'],
                $counts['debit_notes'],
                $counts['settings_updated'] ? ' Master settings updated.' : ''
            ),
            'counts' => $counts,
        ];
    }
}
