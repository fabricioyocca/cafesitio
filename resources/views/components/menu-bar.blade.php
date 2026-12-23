@props(['settings', 'table' => null, 'context' => null])

<header class="menu-bar">
    <div class="container menu-bar__inner">
        <img class="menu-bar__logo" src="{{ $settings['logo'] ?? asset('assets/images/manina/web/logo-ink.webp') }}" alt="MANINA" width="525" height="135">
        @if ($table)
            <p class="menu-bar__table"><strong>{{ $table->name() }}</strong> <span>{{ $table->sector }}</span></p>
        @elseif ($context)
            <p class="menu-bar__table"><strong>{{ $context }}</strong></p>
        @else
            <a class="menu-bar__link" href="{{ route('home') }}">Ver el sitio</a>
        @endif
    </div>
</header>
