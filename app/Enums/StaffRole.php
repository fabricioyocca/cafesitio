<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum StaffRole: string implements HasLabel
{
    case Kitchen = 'kitchen';
    case Waiter = 'waiter';
    case Cashier = 'cashier';

    public function getLabel(): string
    {
        return match ($this) {
            self::Kitchen => 'Cocina',
            self::Waiter => 'Mozo',
            self::Cashier => 'Caja',
        };
    }

    /**
     * Whether the role deals with customers and tables.
     */
    public function servesTables(): bool
    {
        return $this === self::Waiter || $this === self::Cashier;
    }
}
