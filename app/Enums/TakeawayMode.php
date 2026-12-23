<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * How a product can be ordered to take away.
 */
enum TakeawayMode: string implements HasLabel
{
    case Prepaid = 'prepaid';
    case OnRequest = 'on_request';
    case Unavailable = 'unavailable';

    public function getLabel(): string
    {
        return match ($this) {
            self::Prepaid => 'Se prepara en el momento (se paga antes)',
            self::OnRequest => 'Por encargo (el local lo confirma y se paga al retirar)',
            self::Unavailable => 'No se vende para llevar',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::Prepaid => 'Se paga antes',
            self::OnRequest => 'Por encargo',
            self::Unavailable => 'No',
        };
    }
}
