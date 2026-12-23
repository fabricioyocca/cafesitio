<?php

namespace App\Enums;

enum OrderStatus: string
{
    case AwaitingPayment = 'awaiting_payment';
    case Requested = 'requested';
    case New = 'new';
    case Preparing = 'preparing';
    case Ready = 'ready';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::AwaitingPayment => 'Esperando el pago',
            self::Requested => 'Por confirmar',
            self::New => 'Nuevos',
            self::Preparing => 'En preparación',
            self::Ready => 'Listos',
            self::Delivered => 'Entregados',
            self::Cancelled => 'Cancelados',
        };
    }

    /**
     * Statuses shown on the board, in the order the work happens.
     *
     * @return list<self>
     */
    public static function active(): array
    {
        return [self::New, self::Preparing, self::Ready];
    }

    /**
     * One step forward or back, or cancelled while the order is still active. Takeaway orders
     * reach the kitchen by being paid or accepted, never from its screen.
     */
    public function canBecome(self $status): bool
    {
        return match ($this) {
            self::New => in_array($status, [self::Preparing, self::Cancelled], true),
            self::Preparing => in_array($status, [self::Ready, self::New, self::Cancelled], true),
            self::Ready => in_array($status, [self::Delivered, self::Preparing, self::Cancelled], true),
            self::AwaitingPayment, self::Requested, self::Delivered, self::Cancelled => false,
        };
    }
}
