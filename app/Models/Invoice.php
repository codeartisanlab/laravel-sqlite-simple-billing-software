<?php

namespace App\Models;

use App\Enums\InvoiceLayout;
use App\Enums\InvoiceStatus;
use App\Models\CompanySetting;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

class Invoice extends Model
{
    protected $fillable = [
        'client_id', 'invoice_no', 'invoice_date', 'invoice_type', 'status', 'client_name', 'client_address',
        'client_contact_number', 'usd_amount', 'taxable_amount', 'cgst_amount', 'sgst_amount',
        'igst_amount', 'grand_total', 'exchange_rate', 'client_state', 'is_local',
        'apply_gst', 'tax_type', 'purpose_code', 'invoice_layout', 'bank_receipt', 'client_gstin',
    ];

    protected static array $immutableFields = [
        'invoice_no', 'invoice_date', 'invoice_type', 'client_id', 'client_name', 'client_address',
        'client_contact_number', 'usd_amount', 'taxable_amount', 'cgst_amount', 'sgst_amount',
        'igst_amount', 'grand_total', 'exchange_rate', 'client_state', 'is_local',
        'apply_gst', 'tax_type', 'purpose_code', 'invoice_layout', 'client_gstin',
    ];

    protected function casts(): array
    {
        return [
            'invoice_date' => 'date',
            'status' => InvoiceStatus::class,
            'is_local' => 'boolean',
            'apply_gst' => 'boolean',
            'usd_amount' => 'decimal:2',
            'taxable_amount' => 'decimal:2',
            'cgst_amount' => 'decimal:2',
            'sgst_amount' => 'decimal:2',
            'igst_amount' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'exchange_rate' => 'decimal:4',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (Invoice $invoice) {
            if (! $invoice->getOriginal('status') instanceof InvoiceStatus) {
                return;
            }

            if ($invoice->getOriginal('status')->isEditable()) {
                return;
            }

            foreach (static::$immutableFields as $field) {
                if ($invoice->isDirty($field)) {
                    throw ValidationException::withMessages([
                        $field => 'Finalized invoices cannot be edited. Issue a credit or debit note instead.',
                    ]);
                }
            }
        });
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class)->orderBy('sort_order')->orderBy('id');
    }

    public function creditNotes(): HasMany
    {
        return $this->hasMany(CreditNote::class)->orderByDesc('note_date');
    }

    public function debitNotes(): HasMany
    {
        return $this->hasMany(DebitNote::class)->orderByDesc('note_date');
    }

    public function scopeActiveForBalance(Builder $query): Builder
    {
        return $query->whereIn('status', [
            InvoiceStatus::Sent->value,
            InvoiceStatus::Paid->value,
        ]);
    }

    public function scopeExcludingDraftAndVoided(Builder $query): Builder
    {
        return $query->whereNotIn('status', [
            InvoiceStatus::Draft->value,
            InvoiceStatus::Voided->value,
        ]);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (! $term = trim((string) $term)) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($term) {
            $q->where('invoice_no', 'like', "%{$term}%")
                ->orWhere('client_name', 'like', "%{$term}%");
        });
    }

    public function isEditable(): bool
    {
        return $this->status->isEditable();
    }

    public function effectiveLayout(): InvoiceLayout
    {
        if ($this->invoice_layout) {
            return InvoiceLayout::tryFrom($this->invoice_layout) ?? CompanySetting::current()->invoiceLayout();
        }

        return CompanySetting::current()->invoiceLayout();
    }

    public function layoutViewFor(string $channel, ?string $override = null): string
    {
        $layout = $override
            ? (InvoiceLayout::tryFromString($override) ?? $this->effectiveLayout())
            : $this->effectiveLayout();

        return 'invoices.layouts.'.$layout->value.'.'.$channel;
    }

    public function getLineItemsAttribute()
    {
        if (! $this->relationLoaded('items')) {
            $this->load('items');
        }

        if ($this->items->isNotEmpty()) {
            return $this->items;
        }

        return collect([
            new InvoiceItem([
                'description' => $this->purpose_code ?: 'Software Development Services',
                'amount' => $this->usd_amount,
                'sort_order' => 0,
            ]),
        ]);
    }

    public function getAmountAttribute()
    {
        return $this->is_local
            ? (float) $this->usd_amount
            : (float) $this->usd_amount * (float) $this->exchange_rate;
    }

    public function getDisplayTotalAttribute(): float
    {
        return (float) ($this->grand_total ?? $this->usd_amount);
    }

    public function creditedTotal(): float
    {
        return (float) $this->creditNotes()
            ->where('status', 'active')
            ->sum('grand_total');
    }

    public function debitedTotal(): float
    {
        return (float) $this->debitNotes()
            ->where('status', 'active')
            ->sum('grand_total');
    }

    public function remainingCreditable(): float
    {
        return max(0, round($this->display_total - $this->creditedTotal(), 2));
    }

    public static function getNextInvoiceNumber(): string
    {
        $prefix = CompanySetting::current()->invoice_prefix;
        $last = self::where('invoice_no', 'like', $prefix.'%')->orderByDesc('id')->first();

        if (! $last) {
            return $prefix.'001';
        }

        $number = (int) substr($last->invoice_no, -3);

        return $prefix.str_pad($number + 1, 3, '0', STR_PAD_LEFT);
    }
}
