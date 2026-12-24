<?php

namespace App\Enums;

use App\Models\User;
use Filament\Support\Contracts\HasLabel;

enum StaffRole: string implements HasLabel
{
    case Kitchen = 'kitchen';
    case Waiter = 'waiter';
    case Cashier = 'cashier';
    case Manager = 'manager';

    public function getLabel(): string
    {
        return match ($this) {
            self::Kitchen => 'Cocina',
            self::Waiter => 'Mozo',
            self::Cashier => 'Caja',
            self::Manager => 'Encargado de sucursal',
        };
    }

    /**
     * Roles somebody can give. Only administrators appoint managers.
     *
     * @return array<string, string>
     */
    public static function assignableBy(User $user): array
    {
        return collect(self::cases())
            ->reject(fn (self $role): bool => $role === self::Manager && ! $user->is_admin)
            ->mapWithKeys(fn (self $role): array => [$role->value => $role->getLabel()])
            ->all();
    }
}
