@use('App\Enums\OrderStatus')

<x-filament-panels::page>
    <div class="board" wire:poll.5s.keep-alive="checkForOrders">
        <div
            class="board__sound"
            wire:ignore
            x-data="{
                isEnabled: localStorage.getItem('manina-sonido') === '1',
                context: null,
                start() {
                    this.context ??= new AudioContext();
                    this.context.resume();
                },
                toggle() {
                    this.isEnabled = ! this.isEnabled;
                    localStorage.setItem('manina-sonido', this.isEnabled ? '1' : '0');
                    if (this.isEnabled) { this.start(); this.play(); }
                },
                play() {
                    if (! this.context) { return; }
                    [880, 1175].forEach((frequency, index) => {
                        const start = this.context.currentTime + index * 0.22;
                        const oscillator = this.context.createOscillator();
                        const volume = this.context.createGain();
                        oscillator.frequency.value = frequency;
                        volume.gain.setValueAtTime(0.4, start);
                        volume.gain.exponentialRampToValueAtTime(0.001, start + 0.5);
                        oscillator.connect(volume).connect(this.context.destination);
                        oscillator.start(start);
                        oscillator.stop(start + 0.5);
                    });
                },
            }"
            x-on:order-alert.window="isEnabled && play()"
            x-on:pointerdown.window.once="isEnabled && start()"
        >
            <button type="button" class="board__sound-button" x-on:click="toggle()" x-bind:aria-pressed="isEnabled.toString()">
                <span x-text="isEnabled ? 'Sonido activado' : 'Activar sonido'">Activar sonido</span>
            </button>
        </div>

        <div class="board__columns">
            @foreach ($columns as $column)
                <section class="board__column" aria-labelledby="column-{{ $column['status']->value }}">
                    <h2 class="board__title" id="column-{{ $column['status']->value }}">
                        {{ $column['status']->label() }} <span class="board__count">{{ $column['orders']->count() }}</span>
                    </h2>

                    @forelse ($column['orders'] as $order)
                        @php
                            $minutes = (int) $order->created_at->diffInMinutes(now());
                            $isLate = $order->status !== OrderStatus::Ready && $minutes >= config('ordering.late_after_minutes');
                            $table = $order->guest->session->table;
                        @endphp
                        <article class="ticket @if ($isLate) ticket--late @endif" wire:key="order-{{ $order->id }}">
                            <header class="ticket__header">
                                <div>
                                    <h3 class="ticket__table">{{ $table->name() }}</h3>
                                    <p class="ticket__meta">{{ $table->sector }} · {{ $order->guest->name }}</p>
                                </div>
                                <div class="ticket__side">
                                    <p class="ticket__number">{{ $order->displayNumber() }}</p>
                                    <p class="ticket__time">{{ $minutes < 1 ? 'Recién' : "Hace {$minutes} min" }}@if ($isLate) · demorado @endif</p>
                                </div>
                            </header>

                            <ul class="ticket__items">
                                @foreach ($order->items as $item)
                                    <li class="ticket__item">
                                        <p class="ticket__product"><strong>{{ $item->quantity }} ×</strong> {{ $item->name }}</p>
                                        @foreach ($item->removed_ingredients as $ingredient)
                                            <p class="ticket__change ticket__change--without">SIN {{ $ingredient }}</p>
                                        @endforeach
                                        @foreach ($item->extras as $extra)
                                            <p class="ticket__change ticket__change--with">CON {{ $extra['name'] }}</p>
                                        @endforeach
                                        @if ($item->note)
                                            <p class="ticket__note">{{ $item->note }}</p>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>

                            <footer class="ticket__actions">
                                @foreach ([[OrderStatus::Preparing, 'Empezar', OrderStatus::New], [OrderStatus::Ready, 'Listo', OrderStatus::Preparing], [OrderStatus::Delivered, 'Entregado', OrderStatus::Ready]] as [$next, $label, $current])
                                    @if ($order->status === $current && $user->can('moveTo', [$order, $next]))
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
