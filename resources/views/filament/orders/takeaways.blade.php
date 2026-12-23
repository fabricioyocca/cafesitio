@use('App\Enums\OrderStatus')
@use('App\Support\Money')

<x-filament-panels::page>
    <div class="takeaways" wire:poll.5s.keep-alive="refreshBoard">
        <div class="takeaways__bar">
            <p @class(['takeaways__paused' => ! $isAccepting])>{{ $isAccepting ? 'Tomando pedidos para llevar' : 'Pedidos para llevar en pausa' }}</p>
            @if ($canManage)
                {{ $this->toggleAcceptingAction }}
            @endif
            <x-orders.sound />
        </div>

        @foreach ([['requests', 'Por confirmar', $requests, 'No hay encargos esperando respuesta.'], ['upcoming', 'Próximos retiros', $upcoming, 'No hay pedidos para retirar.']] as [$key, $title, $orders, $empty])
            <section aria-labelledby="{{ $key }}-title">
                <h2 class="board__title" id="{{ $key }}-title">{{ $title }} <span class="board__count">{{ $orders->count() }}</span></h2>

                @if ($orders->isEmpty())
                    <p class="board__empty">{{ $empty }}</p>
                @endif

                <div class="takeaways__grid">
                    @foreach ($orders as $order)
                        <article @class(['ticket', 'ticket--late' => $order->status !== OrderStatus::Ready && $order->isLate()]) wire:key="takeaway-{{ $order->id }}">
                            <header class="ticket__header">
                                <div>
                                    <h3 class="ticket__table">{{ $order->takeaway->name }}</h3>
                                    <p class="ticket__pickup">{{ $order->pickupLabel() }}</p>
                                    @if ($canManage)
                                        <p class="ticket__contact"><a href="{{ $order->takeaway->whatsappUrl("Hola {$order->takeaway->name}, te escribimos de MANINA por tu pedido {$order->displayNumber()}.") }}" target="_blank" rel="noopener">WhatsApp {{ $order->takeaway->phone }}</a></p>
                                    @endif
                                </div>
                                <div class="ticket__side">
                                    <p class="ticket__number">{{ $order->displayNumber() }}</p>
                                    <p class="ticket__time">{{ match ($order->status) {
                                        OrderStatus::Requested => 'Sin responder',
                                        OrderStatus::New => 'Sin empezar',
                                        OrderStatus::Preparing => 'En preparación',
                                        OrderStatus::Ready => 'Listo',
                                        default => 'Entregado',
                                    } }}</p>
                                </div>
                            </header>

                            <x-orders.items :order="$order" />

                            <p class="ticket__total"><span>{{ $order->isPaid() ? 'Pagado' : 'Se cobra al retirar' }}</span> <span>{{ Money::format(Money::toCents($order->total)) }}</span></p>

                            <footer class="ticket__actions">
                                @if ($order->status === OrderStatus::Requested && $canManage)
                                    @if ($order->pickup_at->isPast())
                                        <p class="ticket__unpaid">Ya pasó la hora de retiro.</p>
                                    @else
                                        {{ ($this->acceptAction)(['order' => $order->id]) }}
                                    @endif
                                @endif
                                @if ($order->status !== OrderStatus::Requested && ! $order->isPaid() && $canCharge)
                                    {{ ($this->chargeAction)(['order' => $order->id]) }}
                                @endif
                                @if ($order->status === OrderStatus::Ready && $order->isPaid() && $canManage)
                                    <button type="button" class="ticket__button" wire:click="deliver({{ $order->id }})" wire:loading.attr="disabled">Entregado<span class="sr-only"> pedido {{ $order->displayNumber() }}</span></button>
                                @endif
                                @if ($canManage && ! $order->isPaid() && in_array($order->status, [OrderStatus::Requested, OrderStatus::New], true))
                                    {{ ($this->rejectAction)(['order' => $order->id]) }}
                                @endif
                            </footer>
                        </article>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>
</x-filament-panels::page>
