<?php

namespace App\Filament\Orders\Concerns;

use App\Models\Payment;
use App\Services\OnlinePayments;
use App\Support\Money;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;

/**
 * Keeps a page up to date with the payments customers make from their phones.
 */
trait NoticesOnlinePayments
{
    #[Locked]
    public int $lastPaymentId = 0;

    public function mountNoticesOnlinePayments(): void
    {
        $this->lastPaymentId = (int) Payment::query()->max('id');
    }

    /**
     * Called every few seconds by the page.
     */
    public function checkForPayments(): void
    {
        app(OnlinePayments::class)->checkRecent();

        $payments = Payment::query()
            ->where('id', '>', $this->lastPaymentId)
            ->with(['session.table', 'takeaway'])
            ->orderBy('id')
            ->get();

        foreach ($payments as $payment) {
            $this->lastPaymentId = $payment->id;

            if ($payment->isOnline()) {
                $this->announce($payment);
            }
        }
    }

    protected function ticketAction(Payment $payment): Action
    {
        return Action::make('ticket')
            ->label('Ver ticket')
            ->button()
            ->visible(Gate::allows('viewAny', Payment::class))
            ->url(route('filament.pedidos.payments.ticket', $payment), shouldOpenInNewTab: true);
    }

    private function announce(Payment $payment): void
    {
        Notification::make()
            ->success()
            ->title("{$payment->account()->accountName()}: entró un pago de ".Money::format($payment->totalCents()))
            ->body($payment->review_note ? "Mercado Pago. Revisar: {$payment->review_note}" : 'Mercado Pago lo confirmó.')
            ->persistent()
            ->actions([$this->ticketAction($payment)])
            ->send();
    }
}
