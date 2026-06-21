<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    protected $fillable = [
        'client_id', 'invoice_no', 'invoice_date', 'invoice_type', 'client_name', 'client_address',
        'client_contact_number', 'usd_amount', 'exchange_rate', 'client_state', 'is_local',
        'apply_gst',
        'tax_type', 'purpose_code', 'bank_receipt', 'client_gstin'
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class)->orderBy('sort_order')->orderBy('id');
    }

    public function getLineItemsAttribute()
    {
        if (!$this->relationLoaded('items')) {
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

    public static function getNextInvoiceNumber()
    {
        $prefix = "CAL/25-26/";
        $last = self::where('invoice_no', 'like', $prefix . '%')->orderBy('id', 'desc')->first();

        if (!$last) return $prefix . '001';

        $number = (int) substr($last->invoice_no, -3);
        return $prefix . str_pad($number + 1, 3, '0', STR_PAD_LEFT);
    }
}
