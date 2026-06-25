<?php

namespace App\Enums;

enum InvoiceLayout: string
{
    case Classic = 'classic';
    case Modern = 'modern';
    case Minimal = 'minimal';

    public function label(): string
    {
        return match ($this) {
            self::Classic => 'Classic',
            self::Modern => 'Modern',
            self::Minimal => 'Minimal',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Classic => 'Centered header with bordered table — traditional tax invoice look.',
            self::Modern => 'Split header with teal accent bar and clean striped table.',
            self::Minimal => 'Compact, light borders, and generous whitespace.',
        };
    }

    public static function tryFromString(?string $value): ?self
    {
        if ($value === null || $value === '') {
            return null;
        }

        return self::tryFrom($value);
    }
}
