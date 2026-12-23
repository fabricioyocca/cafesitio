@use('App\Models\Order')
@use('App\Models\Payment')
@use('App\Support\Money')

<div class="accounts">
    @forelse ($guests as $guest)
        @php($debt = $guest->billableOrders->reject->isPaid()->sum(fn (Order $order): int => Money::toCents($order->total)))
        <section class="accounts__guest">
            <h3 class="accounts__name">
                <span>{{ $guest->name }}</span>
                @if ($debt > 0)
                    <strong>Debe {{ Money::format($debt) }}</strong>
                @elseif ($guest->billableOrders->isNotEmpty())
                    <strong class="accounts__paid">Pagó todo</strong>
                @endif
            </h3>
            @forelse ($guest->billableOrders as $order)
                <ul class="accounts__items">
                    @foreach ($order->items as $item)
                        <li>
                            <span>{{ $order->displayNumber() }} · {{ $item->quantity }} × {{ $item->name }}@if ($order->isPaid()) <span class="accounts__paid">· Pagado</span>@endif</span>
                            <span>{{ Money::format($item->totalCents()) }}</span>
                        </li>
                    @endforeach
                </ul>
            @empty
                <p class="board__empty">Todavía no pidió nada.</p>
            @endforelse
        </section>
    @empty
        <p class="board__empty">Nadie entró con el código todavía.</p>
    @endforelse

    @if ($payments->isNotEmpty())
        <section>
            <h3 class="accounts__name">Cobros</h3>
            <ul class="accounts__items">
                @foreach ($payments as $payment)
                    <li>
                        <span>{{ $payment->created_at->timezone(config('ordering.timezone'))->format('H:i') }} · {{ $payment->method->getLabel() }}@if ($payment->tipCents() > 0) · incluye {{ Money::format($payment->tipCents()) }} de propina @endif</span>
                        <span>
                            {{ Money::format($payment->totalCents()) }}
                            @can('viewAny', Payment::class)
                                · <a class="payment__ticket" href="{{ route('filament.pedidos.payments.ticket', $payment) }}" target="_blank" rel="noopener">Ticket</a>
                            @endcan
                        </span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</div>
