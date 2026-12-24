@use('App\Support\Money')

<x-filament-panels::page>
    <div class="payments" wire:poll.15s>
        @if ($register)
            <div class="takeaways__bar">
                <p>Abierta desde el {{ $register->created_at->timezone($timezone)->format('d/m H:i') }}@if ($register->openedBy) por {{ $register->openedBy->name }}@endif</p>
                <div class="table-card__actions">
                    {{ $this->moveCashAction }}
                    {{ $this->closeRegisterAction }}
                </div>
            </div>

            <dl class="payments__totals">
                <div class="payments__total payments__total--main"><dt>Efectivo que debería haber</dt><dd>{{ Money::format($register->expectedCents()) }}</dd></div>
                <div class="payments__total"><dt>Con lo que empezó</dt><dd>{{ Money::format(Money::toCents($register->opening_amount)) }}</dd></div>
                <div class="payments__total"><dt>Cobrado en efectivo (con propinas)</dt><dd>{{ Money::format($register->cashSalesCents()) }}</dd></div>
                @foreach ($otherMethods as $method => $cents)
                    <div class="payments__total"><dt>{{ $method }} (no va a la caja)</dt><dd>{{ Money::format($cents) }}</dd></div>
                @endforeach
            </dl>

            <section aria-labelledby="movements-title">
                <h2 class="board__title" id="movements-title">Retiros y agregados</h2>
                <ul class="payments__list">
                    @forelse ($register->movements->sortByDesc('id') as $movement)
                        <li class="payment" wire:key="movement-{{ $movement->id }}">
                            <div>
                                <p class="payment__title">{{ $movement->reason }}</p>
                                <p class="payment__meta">{{ $movement->created_at->timezone($timezone)->format('d/m H:i') }}@if ($movement->user) · {{ $movement->user->name }}@endif</p>
                            </div>
                            <p class="payment__amount">{{ $movement->amountCents() < 0 ? '−' : '+' }} {{ Money::format(abs($movement->amountCents())) }}</p>
                        </li>
                    @empty
                        <li class="board__empty">No hubo movimientos.</li>
                    @endforelse
                </ul>
            </section>
        @else
            <div class="takeaways__bar">
                <p class="takeaways__paused">La caja está cerrada. Lo que cobres en efectivo ahora no se va a sumar.</p>
                {{ $this->openRegisterAction }}
            </div>
        @endif

        <section aria-labelledby="closings-title">
            <h2 class="board__title" id="closings-title">Últimos cierres</h2>
            <ul class="payments__list">
                @forelse ($closings as $closing)
                    <li class="payment" wire:key="closing-{{ $closing->id }}">
                        <div>
                            <p class="payment__title">{{ $closing->created_at->timezone($timezone)->format('d/m H:i') }} a {{ $closing->closed_at->timezone($timezone)->format('d/m H:i') }}</p>
                            <p class="payment__meta">Debía haber {{ Money::format(Money::toCents($closing->expected_amount)) }} · Se contó {{ Money::format(Money::toCents($closing->counted_amount)) }}@if ($closing->closedBy) · Cerró {{ $closing->closedBy->name }}@endif</p>
                            @if ($closing->note)
                                <p class="payment__meta">{{ $closing->note }}</p>
                            @endif
                        </div>
                        <p @class(['payment__amount', 'payment__amount--debt' => $closing->differenceCents() < 0])>{{ $this->describeDifference($closing->differenceCents()) }}</p>
                    </li>
                @empty
                    <li class="board__empty">Todavía no se cerró ninguna caja.</li>
                @endforelse
            </ul>
        </section>
    </div>
</x-filament-panels::page>
