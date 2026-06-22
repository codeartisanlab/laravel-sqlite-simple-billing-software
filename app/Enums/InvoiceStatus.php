<?php

namespace App\Enums;

enum InvoiceStatus: string
{
    case Draft = 'draft';
    case Sent = 'sent';
    case Paid = 'paid';
    case Voided = 'voided';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Sent => 'Sent',
            self::Paid => 'Paid',
            self::Voided => 'Voided',
        };
    }

    public function isEditable(): bool
    {
        return $this === self::Draft;
    }

    public function isFinalized(): bool
    {
        return in_array($this, [self::Sent, self::Paid], true);
    }

    public function isActiveForBalance(): bool
    {
        return in_array($this, [self::Sent, self::Paid], true);
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Draft => 'badge-draft',
            self::Sent => 'badge-sent',
            self::Paid => 'badge-paid',
            self::Voided => 'badge-voided',
        };
    }
}
