@use('App\Enums\OrderStatus')

<x-filament-panels::page>
    <div class="board" wire:poll.5s.keep-alive="checkForOrders">
        <x-orders.sound />
        <x-orders.calls :calls="$calls" :url="$tablesUrl" />

        @if ($requestsCount > 0)
            <p class="board__requests" role="status">
                <a href="{{ $takeawaysUrl }}">{{ $requestsCount === 1 ? 'Hay 1 encargo por confirmar' : "Hay {$requestsCount} encargos por confirmar" }}</a>
            </p>
        @endif

        <div class="board__columns">
            @foreach ($columns as $column)
                <section class="board__column" aria-labelledby="column-{{ $column['status']->value }}">
                    <h2 class="board__title" id="column-{{ $column['status']->value }}">
                        {{ $column['status']->label() }} <span class="board__count">{{ $column['orders']->count() }}</span>
                    </h2>

                    @forelse ($column['orders'] as $order)
                        @php
                            $minutes = (int) $order->kitchenStart()->diffInMinutes(now());
                            $isLate = $order->status !== OrderStatus::Ready && $order->isLate();
                            $table = $order->guest?->session->table;
                        @endphp
                        <article class="ticket @if ($isLate) ticket--late @endif" wire:key="order-{{ $order->id }}">
                            <header class="ticket__header">
                                <div>
                                    <h3 class="ticket__table">{{ $table?->name() ?? 'Para llevar' }}</h3>
                                    <p class="ticket__meta">{{ $table ? "{$table->sector} · {$order->guest->name}" : $order->takeaway->name }}</p>
                                    @if ($order->takenBy)
                                        <p class="ticket__meta">Lo cargó {{ $order->takenBy->name }}</p>
                                    @endif
                                    @if ($order->pickup_at)
                                        <p class="ticket__pickup">Retira: {{ $order->pickupLabel() }}</p>
                                    @endif
                                </div>
                                <div class="ticket__side">
                                    <p class="ticket__number">{{ $order->displayNumber() }}</p>
                                    <p class="ticket__time">{{ $minutes < 1 ? 'Recién' : "Hace {$minutes} min" }}@if ($isLate) · demorado @endif</p>
                                </div>
                            </header>

                            <x-orders.items :order="$order" />

                            <footer class="ticket__actions">
                                @if ($order->status === OrderStatus::Ready && $order->takeaway_id && ! $order->isPaid())
                                    <p class="ticket__unpaid">Se cobra antes de entregar</p>
                                @endif
                                @foreach ([[OrderStatus::Preparing, 'Empezar', OrderStatus::New], [OrderStatus::Ready, 'Listo', OrderStatus::Preparing], [OrderStatus::Delivered, 'Entregado', OrderStatus::Ready]] as [$next, $label, $current])
                                    @if ($order->status === $current && $user->can('moveTo', [$order, $next]) && ($next !== OrderStatus::Delivered || $order->canBeHandedOver()))
                                        <button type="button" class="ticket__button" wire:click="move({{ $order->id }}, '{{ $current->value }}', '{{ $next->value }}')" wire:loading.attr="disabled">
                                            {{ $label }}<span class="sr-only"> pedido {{ $order->displayNumber() }}</span>
                                        </button>
                                    @endif
                                @endforeach

                                @foreach ([[OrderStatus::New, OrderStatus::Preparing], [OrderStatus::Preparing, OrderStatus::Ready]] as [$previous, $current])
                                    @if ($order->status === $current && $user->can('moveTo', [$order, $previous]))
                                        <button type="button" class="ticket__link" wire:click="move({{ $order->id }}, '{{ $current->value }}', '{{ $previous->value }}')" wire:loading.attr="disabled">
                                            Volver atrás<span class="sr-only"> el pedido {{ $order->displayNumber() }}</span>
                                        </button>
                                    @endif
                                @endforeach

                                @if (! $order->isPaid() && $user->can('moveTo', [$order, OrderStatus::Cancelled]))
                                    {{ ($this->cancelOrderAction)(['order' => $order->id, 'from' => $order->status->value]) }}
                                @endif
                            </footer>
                        </article>
                    @empty
                        <p class="board__empty">No hay pedidos.</p>
                    @endforelse
                </section>
            @endforeach
        </div>
    </div>
</x-filament-panels::page>
