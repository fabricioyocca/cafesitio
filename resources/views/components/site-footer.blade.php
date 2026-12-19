@props(['settings', 'section'])

<footer class="site-footer" id="newsletter">
    <div class="container site-footer__grid">
        <div class="site-footer__brand">
            @if ($settings['logo'] ?? null)
                <img class="site-footer__logo--custom" src="{{ $settings['logo'] }}" alt="MANINA" width="525" height="135" loading="lazy" decoding="async">
            @else
                <img src="{{ asset('assets/images/manina/web/logo-paper.webp') }}" alt="MANINA" width="525" height="135" loading="lazy" decoding="async">
            @endif
            <p class="site-footer__tagline">{{ $settings['tagline'] }}. Un lugar para quedarse.</p>
        </div>

        <div class="site-footer__newsletter">
            <p class="eyebrow">{{ $section['eyebrow'] }}</p>
            <h2 class="site-footer__title">{{ $section['title'] }}</h2>
            <p class="site-footer__text">{{ $section['body'] }}</p>

            <form class="newsletter-form" method="POST" action="{{ route('newsletter.store') }}" novalidate>
                @csrf
                <label class="newsletter-form__label" for="newsletter-email">Tu correo electrónico</label>
                <div class="newsletter-form__row">
                    <input
                        class="newsletter-form__input"
                        id="newsletter-email"
                        name="email"
                        type="email"
                        inputmode="email"
                        autocomplete="email"
                        placeholder="nombre@correo.com"
                        value="{{ old('email') }}"
                        required
                        @error('email') aria-invalid="true" aria-describedby="newsletter-error" @enderror
                    >
                    <button class="button button--light" type="submit">
                        <span class="button__label">Suscribirme</span>
                        <x-ui-icon name="arrow" class="button__icon" />
                    </button>
                </div>
                @error('email')
                    <p class="newsletter-form__message newsletter-form__message--error" id="newsletter-error" role="alert">{{ $message }}</p>
                @enderror
                @if (session('newsletter_status'))
                    <p class="newsletter-form__message" role="status">{{ session('newsletter_status') }}</p>
                @endif
            </form>
        </div>
    </div>

    <div class="container site-footer__bottom">
        <ul class="site-footer__socials" aria-label="Redes sociales">
            @foreach ($settings['socials'] as $social)
                <li>
                    <a href="{{ $social['url'] }}" target="_blank" rel="noopener noreferrer">
                        <x-ui-icon :name="$social['network']" />
                        <span>{{ $social['handle'] }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
        <p class="site-footer__copy">© {{ now()->year }} MANINA — {{ $settings['tagline'] }}. Todos los derechos reservados.</p>
    </div>
</footer>
