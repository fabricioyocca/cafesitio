@use('App\Support\Money')

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Ticket {{ $payment->ticketNumber() }} — MANINA</title>
    <link rel="icon" href="{{ asset('favicon-32.png') }}" sizes="32x32" type="image/png">
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body { margin: 0; padding: 1.5rem; background: #f2efe8; color: #090909; font-family: ui-sans-serif, system-ui, sans-serif; font-size: 10pt; line-height: 1.4; }
        .toolbar { max-width: 80mm; margin: 0 auto 1rem; }
        .toolbar button { width: 100%; min-height: 2.75rem; border: 0; border-radius: 999px; background: #090909; color: #f2efe8; font: inherit; font-size: 1rem; cursor: pointer; }
        .toolbar button:focus-visible { outline: 2px solid #090909; outline-offset: 3px; }
        .ticket { max-width: 80mm; margin: 0 auto; padding: 6mm 5mm; background: #fff; }
        .ticket p { margin: 0; }
        .ticket__header, .ticket__footer { text-align: center; }
        .ticket__logo { width: 44mm; height: auto; margin-bottom: 2mm; }
        .ticket__section { margin-top: 3mm; padding-top: 3mm; border-top: 1px dashed #090909; }
        .ticket__title { margin: 0; font-size: 11pt; font-weight: 700; }
        .ticket__guest { margin: 2mm 0 1mm; font-size: 10pt; font-weight: 700; }
        .ticket__row { display: flex; justify-content: space-between; gap: 3mm; margin: 0; }
        .ticket__row span:first-child, .ticket__row dt { overflow-wrap: anywhere; }
        .ticket__row span:last-child, .ticket__row dd { flex: none; margin: 0; font-variant-numeric: tabular-nums; }
        .ticket__items { margin: 0; padding: 0; list-style: none; }
        .ticket__facts { margin-bottom: 0; }
        .ticket__extra { padding-left: 5mm; font-size: 9pt; }
        .ticket__total { margin-top: 2mm; font-size: 15pt; font-weight: 700; }
        .ticket__void { margin-top: 3mm; padding: 2mm; border: 2px solid #090909; font-weight: 700; text-align: center; }
        .ticket__legal { margin-top: 2mm !important; font-size: 8pt; }
        @page { margin: 0; }
        @media print {
            body { padding: 0; background: #fff; }
            .toolbar { display: none; }
        }
    </style>
</head>
<body>
    <div class="toolbar"><button type="button" onclick="window.print()">Imprimir ticket</button></div>

    <main class="ticket">
        <header class="ticket__header">
            <img class="ticket__logo" src="{{ asset('assets/images/manina/web/logo-ink.png') }}" alt="MANINA">
            @if (filled($settings['address'] ?? null))
                <p>{{ $settings['address'] }}@if (filled($settings['city'] ?? null)), {{ $settings['city'] }}@endif</p>
            @endif
        </header>

        @if ($payment->isVoided())
            <p class="ticket__void">ANULADO<br>{{ $payment->void_reason }}</p>
        @endif

        <section class="ticket__section">
            <h1 class="ticket__title">Ticket {{ $payment->ticketNumber() }}</h1>
            <p>{{ $payment->account()->accountName() }}@if ($payment->takeaway) · {{ $payment->orders->map->displayNumber()->join(', ') }}@endif · {{ $payment->created_at->timezone(config('ordering.timezone'))->format('d/m/Y H:i') }}</p>
        </section>

        @if ($ordersByGuest->isNotEmpty())
            <section class="ticket__section">
                @foreach ($ordersByGuest as $orders)
                    @if ($ordersByGuest->count() > 1)
                        <h2 class="ticket__guest">{{ $orders->first()->guest->name }}</h2>
                    @endif
                    <ul class="ticket__items">
                        @foreach ($orders->flatMap->items as $item)
                            <li>
                                <p class="ticket__row"><span>{{ $item->quantity }} × {{ $item->name }}</span><span>{{ Money::format($item->totalCents()) }}</span></p>
                                @if ($item->extras)
                                    <p class="ticket__extra">Con {{ collect($item->extras)->pluck('name')->join(', ') }}</p>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endforeach
            </section>
        @endif

        <dl class="ticket__section ticket__facts">
            @if ($tipCents > 0)
                <div class="ticket__row"><dt>Consumo</dt><dd>{{ Money::format($totalCents - $tipCents) }}</dd></div>
                <div class="ticket__row"><dt>Propina</dt><dd>{{ Money::format($tipCents) }}</dd></div>
            @endif
            <div class="ticket__row ticket__total"><dt>Total</dt><dd>{{ Money::format($totalCents) }}</dd></div>
            @if ($parts->count() === 1)
                <div class="ticket__row"><dt>Pagado con</dt><dd>{{ $payment->method->getLabel() }}</dd></div>
            @else
                @foreach ($parts as $part)
                    <div class="ticket__row"><dt>{{ $part->method->getLabel() }}</dt><dd>{{ Money::format($part->totalCents()) }}</dd></div>
                @endforeach
            @endif
            @foreach ($parts->filter(fn ($part) => $part->changeCents() > 0) as $part)
                <div class="ticket__row"><dt>Entregó en efectivo</dt><dd>{{ Money::format(Money::toCents($part->cash_received)) }}</dd></div>
                <div class="ticket__row"><dt>Vuelto</dt><dd>{{ Money::format($part->changeCents()) }}</dd></div>
            @endforeach
            @if ($payment->isOnline())
                <div class="ticket__row"><dt>Operación</dt><dd>{{ $payment->external_id }}</dd></div>
            @endif
        </dl>

        <footer class="ticket__section ticket__footer">
            <p>¡Gracias por tu visita!</p>
            <p class="ticket__legal">Documento no válido como factura</p>
        </footer>
    </main>
</body>
</html>
