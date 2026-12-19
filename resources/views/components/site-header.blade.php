@props(['settings'])

@php
    $navigation = [
        ['href' => '#inicio', 'label' => 'Inicio'],
        ['href' => '#carta', 'label' => 'Carta'],
        ['href' => '#novedades', 'label' => 'Novedades'],
        ['href' => '#galeria', 'label' => 'Galería'],
        ['href' => '#espacio', 'label' => 'Espacio'],
        ['href' => '#contacto', 'label' => 'Contacto'],
    ];
    $reservationUrl = $settings['whatsapp']
        ? 'https://wa.me/'.preg_replace('/\D+/', '', $settings['whatsapp']).'?text='.rawurlencode('Hola MANINA, quiero reservar una mesa.')
        : ($settings['socials'][0]['url'] ?? '#contacto');
@endphp

<header class="site-header" data-site-header>
    <div class="site-header__inner">
        <a class="site-header__brand" href="#inicio" aria-label="MANINA, volver al inicio">
            <img src="{{ $settings['logo'] ?? asset('assets/images/manina/web/logo-ink.webp') }}" alt="" width="525" height="135">
        </a>

        <nav class="site-nav" id="site-nav" aria-label="Principal" data-site-nav>
            <ul class="site-nav__list">
                @foreach ($navigation as $item)
                    <li><a class="site-nav__link" href="{{ $item['href'] }}" data-nav-link>{{ $item['label'] }}</a></li>
                @endforeach
            </ul>
            <a class="site-nav__mobile-cta" href="{{ $reservationUrl }}" target="_blank" rel="noopener noreferrer">
                Reservar una mesa <x-ui-icon name="arrow" />
            </a>
        </nav>

        <div class="site-header__actions">
            <x-button :href="$reservationUrl" variant="solid" :icon="$settings['whatsapp'] ? 'whatsapp' : 'arrow'" class="site-header__cta" external>
                Reservar
            </x-button>
            <button class="site-header__toggle" type="button" aria-controls="site-nav" aria-expanded="false" data-nav-toggle>
                <span class="sr-only" data-nav-toggle-label>Abrir menú</span>
                <span class="site-header__toggle-lines" aria-hidden="true"><span></span><span></span></span>
            </button>
        </div>
    </div>
</header>
