<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum PaymentMethod: string implements HasLabel
{
    case Cash = 'cash';
    case Card = 'card';
    case Transfer = 'transfer';
    case MercadoPago = 'mercado_pago';

    public function getLabel(): string
    {
        return match ($this) {
            self::Cash => 'Efectivo',
            self::Card => 'Tarjeta',
            self::Transfer => 'Transferencia o QR',
            self::MercadoPago => 'Mercado Pago',
        };
    }

    /**
     * Methods the cashier records by hand. Mercado Pago payments are only recorded
     * after confirming them with its API.
     *
     * @return array<string, string>
     */
    public static function atTheCounter(): array
    {
        return collect([self::Cash, self::Card, self::Transfer])
            ->mapWithKeys(fn (self $method): array => [$method->value => $method->getLabel()])
            ->all();
    }
}
