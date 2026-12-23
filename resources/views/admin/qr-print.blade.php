<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="referrer" content="same-origin">
    <title>Códigos QR para imprimir — MANINA</title>
    <link rel="icon" href="{{ asset('favicon-32.png') }}" sizes="32x32" type="image/png">
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body { margin: 0; padding: 1.5rem; background: #f2efe8; color: #090909; font-family: ui-sans-serif, system-ui, sans-serif; line-height: 1.5; }
        .toolbar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem; max-width: 190mm; margin: 0 auto 1.5rem; }
        .toolbar p { margin: 0; }
        .toolbar button { min-height: 2.75rem; padding: 0 1.5rem; border: 0; border-radius: 999px; background: #090909; color: #f2efe8; font: inherit; cursor: pointer; }
        .toolbar button:focus-visible { outline: 2px solid #090909; outline-offset: 3px; }
        .warning { max-width: 190mm; margin: 0 auto 1.5rem; padding: 1rem 1.25rem; border: 1px solid #b45309; border-radius: 6px; background: #fffbeb; }
        .cards { display: grid; grid-template-columns: repeat(auto-fill, minmax(80mm, 1fr)); gap: 6mm; max-width: 190mm; margin: 0 auto; }
        .card { display: flex; flex-direction: column; align-items: center; padding: 8mm 6mm; border: 1px dashed #b7a68f; border-radius: 4mm; background: #fff; text-align: center; break-inside: avoid; }
        .card__logo { width: 32mm; height: auto; }
        .card__title { margin: 5mm 0 0; font-family: Georgia, 'Times New Roman', serif; font-size: 26pt; font-weight: 400; line-height: 1.1; }
        .card__subtitle { margin: 1mm 0 0; color: #6b5e4c; font-size: 9pt; letter-spacing: .18em; text-transform: uppercase; }
        .card__qr { width: 52mm; height: 52mm; margin: 3mm 0; }
        .card__hint { margin: 0; font-size: 10pt; }
        @page { size: A4; margin: 10mm; }
        @media print {
            body { padding: 0; background: #fff; }
            .toolbar, .warning { display: none; }
            .cards { grid-template-columns: repeat(2, 1fr); }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <p>{{ count($cards) }} {{ count($cards) === 1 ? 'código' : 'códigos' }} para imprimir en hoja A4.</p>
        <button type="button" onclick="window.print()">Imprimir</button>
    </div>

    @unless ($isPublicAddress)
        <p class="warning" role="note">
            <strong>Solo para pruebas.</strong> Estos códigos apuntan a {{ $host }}, que no es una dirección con HTTPS.
            Cuando el sitio tenga su dominio definitivo, entrá al panel desde ahí e imprimilos de nuevo.
        </p>
    @endunless

    <main class="cards">
        @forelse ($cards as $card)
            <article class="card">
                <img class="card__logo" src="{{ asset('assets/images/manina/web/logo-ink.webp') }}" alt="MANINA" width="525" height="135">
                <h1 class="card__title">{{ $card['title'] }}</h1>
                <p class="card__subtitle">{{ $card['subtitle'] }}</p>
                <img class="card__qr" src="{{ $card['qr'] }}" alt="Código QR de {{ $card['title'] }}">
                <p class="card__hint">{{ $card['hint'] }}</p>
            </article>
        @empty
            <p>No hay mesas activas para imprimir.</p>
        @endforelse
    </main>
</body>
</html>
