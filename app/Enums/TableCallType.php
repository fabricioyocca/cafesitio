<?php

namespace App\Enums;

enum TableCallType: string
{
    case Waiter = 'waiter';
    case Bill = 'bill';

    /**
     * What the staff reads after the name of the table.
     */
    public function label(): string
    {
        return match ($this) {
            self::Waiter => 'llama al mozo',
            self::Bill => 'pide la cuenta',
        };
    }
}
