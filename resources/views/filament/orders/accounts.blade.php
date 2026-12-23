@use('App\Models\Order')
@use('App\Support\Money')

<div class="accounts">
    @forelse ($guests as $guest)
        <section class="accounts__guest">
            <h3 class="accounts__name">
                <span>{{ $guest->name }}</span>
                <strong>{{ Money::format($guest->billableOrders->sum(fn (Order $order): int => Money::toCents($order->total))) }}</strong>
            </h3>
            @forelse ($guest->billableOrders as $order)
                <ul class="accounts__items">
                    @foreach ($order->items as $item)
                        <li><span>{{ $order->displayNumber() }} · {{ $item->quantity }} × {{ $item->name }}</span> <span>{{ Money::format($item->totalCents()) }}</span></li>
                    @endforeach
                </ul>
            @empty
                <p class="board__empty">Todavía no pidió nada.</p>
            @endforelse
        </section>
    @empty
        <p class="board__empty">Nadie entró con el código todavía.</p>
    @endforelse
</div>
