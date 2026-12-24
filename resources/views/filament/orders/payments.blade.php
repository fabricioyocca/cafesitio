@use('App\Support\Money')

<x-filament-panels::page>
    <div class="payments" wire:poll.5s.keep-alive="checkForPayments">
        <label class="payments__date">Día <input type="date" wire:model.live="date"></label>

        <dl class="payments__totals">
            <div class="payments__total payments__total--main"><dt>Total cobrado</dt><dd>{{ Money::format($total) }}</dd></div>
            @foreach ($totalsByMethod as $method => $cents)
                <div class="payments__total"><dt>{{ $method }}</dt><dd>{{ Money::format($cents) }}</dd></div>
            @endforeach
            <div class="payments__total"><dt>Propinas (incluidas en el total)</dt><dd>{{ Money::format($tips) }}</dd></div>
        </dl>

        <section aria-labelledby="payments-title">
            <h2 class="board__title" id="payments-title">Cobros del día</h2>
            <ul class="payments__list">
                @forelse ($payments as $payment)
                    @php($orders = $payment->main()->orders)
                    <li class="payment @if ($payment->isVoided()) payment--voided @endif" wire:key="payment-{{ $payment->id }}">
                        <div>
                            <p class="payment__title">{{ $payment->account()->accountName() }}@if ($orders->isNotEmpty()) · {{ $payment->takeaway ? $orders->map->displayNumber()->join(', ') : $orders->pluck('guest')->unique('id')->pluck('name')->join(', ') }}@endif</p>
                            <p class="payment__meta">
                                {{ $payment->created_at->timezone($timezone)->format('H:i') }} · {{ $payment->method->getLabel() }}@if ($payment->isOnline()) · Desde el celular · Operación {{ $payment->external_id }}@elseif ($payment->receivedBy) · Cobró {{ $payment->receivedBy->name }}@endif
                            </p>
                            @if ($payment->split_of || $payment->otherParts->isNotEmpty())
                                <p class="payment__meta">Parte de un pago con varios medios</p>
                            @endif
                            @if ($payment->changeCents() > 0)
                                <p class="payment__meta">Pagó con {{ Money::format(Money::toCents($payment->cash_received)) }} · Vuelto {{ Money::format($payment->changeCents()) }}</p>
                            @endif
                            @if ($payment->review_note)
                                <p class="payment__void"><strong>Revisar:</strong> {{ $payment->review_note }}</p>
                            @endif
                            @if ($payment->isVoided())
                                <p class="payment__void">Anulado: {{ $payment->void_reason }}</p>
                            @endif
                        </div>
                        <div class="payment__side">
                            <p class="payment__amount">{{ Money::format($payment->totalCents()) }}</p>
                            @if ($payment->tipCents() > 0)
                                <p class="payment__meta">Propina {{ Money::format($payment->tipCents()) }}</p>
                            @endif
                            <a class="payment__ticket" href="{{ route('filament.pedidos.payments.ticket', $payment) }}" target="_blank" rel="noopener">Ver ticket</a>
                            @if (! $payment->isVoided() && $payment->isOnline())
                                {{ ($this->recheckPaymentAction)(['payment' => $payment->id]) }}
                            @elseif (! $payment->isVoided() && $payment->account()->acceptsPayments())
                                {{ ($this->voidPaymentAction)(['payment' => $payment->id]) }}
                            @endif
                        </div>
                    </li>
                @empty
                    <li class="board__empty">No hay cobros en este día.</li>
                @endforelse
            </ul>
        </section>

        @if ($unpaidSessions->isNotEmpty())
            <section aria-labelledby="unpaid-title">
                <h2 class="board__title" id="unpaid-title">Mesas cerradas sin cobrar</h2>
                <ul class="payments__list">
                    @foreach ($unpaidSessions as $session)
                        <li class="payment" wire:key="unpaid-{{ $session->id }}">
                            <div>
                                <p class="payment__title">{{ $session->table->name() }}</p>
                                <p class="payment__meta">{{ $session->closed_at->timezone($timezone)->format('H:i') }} · {{ $session->unpaid_reason }}</p>
                            </div>
                            <p class="payment__amount payment__amount--debt">{{ Money::format(Money::toCents($session->debt)) }}</p>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
</x-filament-panels::page>
