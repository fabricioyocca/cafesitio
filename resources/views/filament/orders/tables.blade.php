@use('App\Models\Payment')
@use('App\Support\Money')

<x-filament-panels::page>
    <div class="tables" wire:poll.5s.keep-alive="refreshBoard">
        <div>
            <x-orders.sound />
            <x-orders.calls :calls="$calls" />
        </div>
        @forelse ($sectors as $sector => $tables)
            <section aria-labelledby="sector-{{ $loop->index }}">
                <h2 class="board__title" id="sector-{{ $loop->index }}">{{ $sector }}</h2>
                <div class="tables__grid">
                    @foreach ($tables as $table)
                        @php
                            $session = $table->openSession;
                            $consumption = Money::toCents($session?->consumption);
                            $debt = Money::toCents($session?->debt);
                            $isPaid = $consumption > 0 && $debt === 0;
                        @endphp
                        <article class="table-card @if ($session) table-card--open @endif @if ($isPaid) table-card--paid @endif" wire:key="table-{{ $table->id }}">
                            <header class="table-card__header">
                                <h3 class="table-card__name">{{ $table->name() }}</h3>
                                <p class="table-card__state">{{ match (true) { $isPaid => '✓ Pagada', $session !== null => 'Abierta', default => 'Libre' } }}</p>
                            </header>

                            @if ($session)
                                <p class="table-card__code"><span>Código</span> <strong>{{ $session->code }}</strong></p>
                                @if ($isBlocked($table))
                                    <p class="table-card__warning" role="alert">Bloqueada por muchos códigos fallidos. Generá uno nuevo.</p>
                                @endif
                                @foreach ($calls->where('table_session_id', $session->id) as $call)
                                    <p class="table-card__paying">{{ ucfirst($call->description()) }} ({{ $call->guest->name }})</p>
                                @endforeach
                                @if ($session->active_checkouts_count > 0)
                                    <p class="table-card__paying">Pagando con Mercado Pago…</p>
                                @endif
                                <dl class="table-card__facts">
                                    <div><dt>Personas</dt><dd>{{ $session->guests_count }}</dd></div>
                                    <div><dt>Sin entregar</dt><dd>{{ $session->pending_orders_count }}</dd></div>
                                    <div><dt>Consumo</dt><dd>{{ Money::format($consumption) }}</dd></div>
                                    <div><dt>Pagado</dt><dd>{{ Money::format($consumption - $debt) }}</dd></div>
                                    <div class="table-card__debt"><dt>Falta cobrar</dt><dd>{{ Money::format($debt) }}</dd></div>
                                </dl>
                                <footer class="table-card__actions">
                                    @if ($debt === 0)
                                        {{ ($this->releaseTableAction)(['table' => $table->id, 'paid' => $isPaid]) }}
                                    @endif
                                    @if ($debt > 0 && auth()->user()->can('create', Payment::class))
                                        {{ ($this->chargeTableAction)(['table' => $table->id]) }}
                                    @endif
                                    {{ ($this->takeOrderAction)(['table' => $table->id]) }}
                                    {{ ($this->viewAccountsAction)(['table' => $table->id]) }}
                                    {{ ($this->renewCodeAction)(['table' => $table->id]) }}
                                    @if ($debt > 0)
                                        @can('close', $session)
                                            {{ ($this->closeTableAction)(['table' => $table->id]) }}
                                        @endcan
                                    @endif
                                </footer>
                            @else
                                <footer class="table-card__actions">{{ ($this->openTableAction)(['table' => $table->id]) }}</footer>
                            @endif
                        </article>
                    @endforeach
                </div>
            </section>
        @empty
            <p class="board__empty">Todavía no hay mesas activas. Se cargan desde el panel de administración.</p>
        @endforelse
    </div>
</x-filament-panels::page>
