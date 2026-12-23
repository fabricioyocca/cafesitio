@use('App\Models\TableSession')
@use('App\Support\Money')

<x-filament-panels::page>
    <div class="tables" wire:poll.10s>
        @forelse ($sectors as $sector => $tables)
            <section aria-labelledby="sector-{{ $loop->index }}">
                <h2 class="board__title" id="sector-{{ $loop->index }}">{{ $sector }}</h2>
                <div class="tables__grid">
                    @foreach ($tables as $table)
                        @php($session = $table->openSession)
                        <article class="table-card @if ($session) table-card--open @endif" wire:key="table-{{ $table->id }}">
                            <header class="table-card__header">
                                <h3 class="table-card__name">{{ $table->name() }}</h3>
                                <p class="table-card__state">{{ $session ? 'Abierta' : 'Libre' }}</p>
                            </header>

                            @if ($session)
                                <p class="table-card__code"><span>Código</span> <strong>{{ $session->code }}</strong></p>
                                @if ($isBlocked($table))
                                    <p class="table-card__warning" role="alert">Bloqueada por muchos códigos fallidos. Generá uno nuevo.</p>
                                @endif
                                <dl class="table-card__facts">
                                    <div><dt>Personas</dt><dd>{{ $session->guests_count }}</dd></div>
                                    <div><dt>Sin entregar</dt><dd>{{ $session->pending_orders_count }}</dd></div>
                                    <div><dt>Consumo</dt><dd>{{ Money::format(Money::toCents($session->consumption)) }}</dd></div>
                                </dl>
                                <footer class="table-card__actions">
                                    {{ ($this->viewAccountsAction)(['table' => $table->id]) }}
                                    {{ ($this->renewCodeAction)(['table' => $table->id]) }}
                                    @can('close', $session)
                                        {{ ($this->closeTableAction)(['table' => $table->id]) }}
                                    @endcan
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
