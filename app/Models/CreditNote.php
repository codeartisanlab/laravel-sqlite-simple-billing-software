<?php

namespace App\Models;

use App\Enums\AdjustmentNoteStatus;
use App\Models\CompanySetting;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CreditNote extends Model
{
    protected $fillable = [
        'invoice_id', 'client_id', 'note_no', 'note_date', 'client_name', 'client_address',
        'client_contact_number', 'client_gstin', 'client_state', 'taxable_amount',
        'cgst_amount', 'sgst_amount', 'igst_amount', 'grand_total', 'is_local',
        'apply_gst', 'tax_type', 'exchange_rate', 'reason', 'status',
    ];

    protected function casts(): array
    {
        return [
            'note_date' => 'date',
            'status' => AdjustmentNoteStatus::class,
            'is_local' => 'boolean',
            'apply_gst' => 'boolean',
            'taxable_amount' => 'decimal:2',
            'cgst_amount' => 'decimal:2',
            'sgst_amount' => 'decimal:2',
            'igst_amount' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'exchange_rate' => 'decimal:4',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(CreditNoteItem::class)->orderBy('sort_order')->orderBy('id');
    }

    public static function getNextNoteNumber(): string
    {
        $settings = CompanySetting::current();
        $year = now()->format('Y');
        $prefix = rtrim($settings->credit_note_prefix ?: "CN-{$year}-", '-').'-';

        if (! str_contains($prefix, (string) $year)) {
            $prefix = "CN-{$year}-";
        }

        $last = self::where('note_no', 'like', $prefix.'%')->orderByDesc('id')->first();

        if (! $last) {
            return $prefix.'0001';
        }

        $number = (int) substr($last->note_no, -4);

        return $prefix.str_pad($number + 1, 4, '0', STR_PAD_LEFT);
    }
}
