@extends('layouts.app')

@section('title', 'MANINA — Cocina y café')
@section('description', $sections['hero']['body'])

@push('head')
    @if ($sections['hero']['image'])
        <link rel="preload" as="image" href="{{ $sections['hero']['image'] }}" @if ($sections['hero']['srcset']) imagesrcset="{{ $sections['hero']['srcset'] }}" imagesizes="(max-width: 900px) 20rem, 21rem" @endif fetchpriority="high">
    @endif
    <script type="application/ld+json">{!! json_encode([
        '@context' => 'https://schema.org',
        '@type' => 'CafeOrCoffeeShop',
        'name' => 'MANINA',
        'description' => $sections['hero']['body'],
        'url' => route('home'),
        'image' => asset('assets/images/manina/web/og-image.jpg'),
        'servesCuisine' => ['Café de especialidad', 'Pastelería', 'Cocina de autor'],
        'sameAs' => array_column($settings['socials'], 'url'),
        'address' => $settings['address'] ? ['@type' => 'PostalAddress', 'streetAddress' => $settings['address'], 'addressLocality' => $settings['city']] : null,
        'telephone' => $settings['phone'] ?: null,
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@php
    $whatsappUrl = $settings['whatsapp']
        ? 'https://wa.me/'.preg_replace('/\D+/', '', $settings['whatsapp'])
        : null;
    $instagram = collect($settings['socials'])->firstWhere('network', 'instagram');
@endphp

@section('content')
    <x-site-header :settings="$settings" />

    <main id="main-content">
        {{-- Hero --}}
        <section class="hero" id="inicio" aria-labelledby="hero-title">
            <div class="container hero__inner">
                <div class="hero__meta" data-hero-item>
                    <p class="eyebrow">{{ $sections['hero']['eyebrow'] }}</p>
                    <span class="hero__meta-rule" aria-hidden="true"></span>
                    <p class="eyebrow">N.º 01 — {{ $settings['tagline'] }}</p>
                </div>

                <h1 class="hero-wordmark" id="hero-title" data-hero-wordmark>
                    <span class="sr-only">MANINA — {{ $settings['tagline'] }}</span>
                    <span class="hero-wordmark__letters" aria-hidden="true">
                        @foreach (mb_str_split('MANINA') as $letter)
                            <span class="hero-wordmark__mask" style="--i: {{ $loop->index }}">
                                <span class="hero-wordmark__letter" data-hero-letter>{{ $letter }}</span>
                            </span>
                        @endforeach
                    </span>
                </h1>

                <div class="hero__content">
                    <div class="hero__copy">
                        <p class="hero__title" data-hero-item>{{ $sections['hero']['title'] }}</p>
                        <p class="hero__body" data-hero-item>{{ $sections['hero']['body'] }}</p>
                        <div class="hero__actions" data-hero-item>
                            <x-button href="#carta">Ver carta</x-button>
                            <x-button href="#contacto" variant="outline" icon="pin">Cómo llegar</x-button>
                        </div>
                    </div>

                    <figure class="hero__figure">
                        @if ($sections['hero']['image'])
                            <div class="hero__frame">
                                <div class="hero__image" data-parallax>
                                    <x-picture :src="$sections['hero']['image']" :srcset="$sections['hero']['srcset']" sizes="(max-width: 900px) 20rem, 21rem" :alt="$sections['hero']['image_alt']" width="338" height="450" eager />
                                </div>
                            </div>
                        @endif
                        <figcaption class="hero__caption">
                            <span>La barra</span>
                            <span aria-hidden="true">—</span>
                            <span>Café molido al momento</span>
                        </figcaption>
                    </figure>
                </div>

                <a class="hero__scroll" href="#manina" data-hero-item>
                    <span>Descubrir</span>
                    <span class="hero__scroll-line" aria-hidden="true"></span>
                </a>
            </div>
        </section>

        {{-- Identidad --}}
        <section class="identity section section--ink" id="manina" aria-labelledby="identity-title">
            <div class="container">
                <div class="split">
                    @if ($sections['identity']['image'])
                        <figure class="split__media frame" data-reveal-image>
                            <x-picture :src="$sections['identity']['image']" :srcset="$sections['identity']['srcset']" sizes="(max-width: 900px) 100vw, 40vw" :alt="$sections['identity']['image_alt']" width="400" height="484" />
                        </figure>
                    @endif
                    <div class="split__copy">
                        <x-section-heading number="01" :eyebrow="$sections['identity']['eyebrow']" :title="$sections['identity']['title']" id="identity-title" />
                        <div class="prose" data-reveal>
                            @foreach (preg_split('/\n\s*\n/', $sections['identity']['body']) as $paragraph)
                                <p>{{ $paragraph }}</p>
                            @endforeach
                        </div>
                        <x-button href="#carta" variant="outline-light" data-reveal>Conocé la carta</x-button>
                    </div>
                </div>

                @if (! empty($sections['identity']['secondary_image']))
                    <div class="split split--reverse identity__second">
                        <figure class="split__media frame" data-reveal-image>
                            <x-picture :src="$sections['identity']['secondary_image']" :alt="$sections['identity']['secondary_image_alt']" width="400" height="482" />
                        </figure>
                        <div class="split__copy">
                            <p class="quote" data-reveal>“Cocinamos lo que nos gusta comer, todos los días, desde temprano.”</p>
                            <p class="quote__author" data-reveal>— La cocina de Manina</p>
                        </div>
                    </div>
                @endif
            </div>
        </section>

        {{-- Carta --}}
        <section class="menu section section--paper" id="carta" aria-labelledby="menu-title">
            <div class="container">
                <div class="menu__header">
                    <x-section-heading number="02" eyebrow="La carta" title="Para todos los días." id="menu-title" lead="Café de especialidad, panadería de masa madre y cocina simple, hecha con tiempo." />

                    @if (count($categories) > 1)
                        <div class="menu-filters" role="group" aria-label="Filtrar la carta por categoría" data-menu-filters>
                            <button class="menu-filters__button" type="button" aria-pressed="true" data-filter="*">Todo</button>
                            @foreach ($categories as $category)
                                <button class="menu-filters__button" type="button" aria-pressed="false" data-filter="{{ $category }}">{{ $category }}</button>
                            @endforeach
                        </div>
                    @endif
                </div>

                @if (count($products))
                    <div class="menu__grid" data-menu-grid>
                        @foreach ($products as $product)
                            <x-product-card :product="$product" />
                        @endforeach
                    </div>
                    <p class="sr-only" role="status" data-menu-status></p>
                @else
                    <p class="empty-state">Estamos preparando la carta. Volvé pronto.</p>
                @endif
            </div>
        </section>

        {{-- Novedades --}}
        <section class="news section section--paper-deep" id="novedades" aria-labelledby="news-title">
            <div class="container">
                <x-section-heading number="03" eyebrow="Novedades" title="Lo nuevo en Manina." id="news-title" />

                @if (count($posts))
                    <div class="news__grid">
                        @foreach ($posts as $post)
                            <x-post-card :post="$post" />
                        @endforeach
                    </div>
                @else
                    <p class="empty-state">Pronto vas a encontrar acá nuestras novedades.</p>
                @endif
            </div>
        </section>

        {{-- Redes --}}
        <section class="social-strip" aria-labelledby="social-title">
            <div class="container social-strip__inner">
                <div class="social-strip__copy">
                    <p class="eyebrow">{{ $sections['social']['eyebrow'] }}</p>
                    <h2 class="social-strip__title" id="social-title">{{ $sections['social']['title'] }}</h2>
                </div>
                <ul class="social-strip__links">
                    @foreach ($settings['socials'] as $social)
                        <li>
                            <a class="social-link" href="{{ $social['url'] }}" target="_blank" rel="noopener noreferrer">
                                <x-ui-icon :name="$social['network']" class="social-link__icon" />
                                <span class="social-link__text">
                                    <span class="social-link__handle">{{ $social['handle'] }}</span>
                                    <span class="social-link__label">{{ $social['label'] }}</span>
                                </span>
                                <x-ui-icon name="arrow" class="social-link__arrow" />
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>

        {{-- Galería --}}
        <section class="gallery" id="galeria" aria-labelledby="gallery-title">
            <h2 class="sr-only" id="gallery-title">Galería</h2>
            @if (count($gallery))
                <ul class="gallery__grid" data-gallery>
                    @foreach ($gallery as $photo)
                        <li class="gallery__item">
                            <a class="gallery__link" href="{{ $photo['image'] }}" data-gallery-item data-caption="{{ $photo['alt'] }}">
                                <x-picture :src="$photo['image']" :srcset="$photo['srcset']" sizes="(max-width: 760px) 50vw, 25vw" :alt="$photo['alt']" width="400" height="400" />
                                <span class="gallery__overlay" aria-hidden="true">
                                    <span>{{ $photo['category'] }}</span>
                                    <x-ui-icon name="zoom" />
                                </span>
                                <span class="sr-only">Ampliar imagen</span>
                            </a>
                        </li>
                    @endforeach
                </ul>

                <dialog class="lightbox" aria-label="Imagen ampliada" data-lightbox>
                    <figure class="lightbox__figure">
                        <img src="" alt="" data-lightbox-image>
                        <figcaption class="lightbox__caption" data-lightbox-caption></figcaption>
                    </figure>
                    <button class="lightbox__button lightbox__button--prev" type="button" data-lightbox-prev aria-label="Imagen anterior"><x-ui-icon name="arrow-left" /></button>
                    <button class="lightbox__button lightbox__button--next" type="button" data-lightbox-next aria-label="Imagen siguiente"><x-ui-icon name="arrow" /></button>
                    <button class="lightbox__button lightbox__button--close" type="button" data-lightbox-close aria-label="Cerrar"><x-ui-icon name="close" /></button>
                </dialog>
            @endif
        </section>

        {{-- Espacio --}}
        <section class="space section section--ink" id="espacio" aria-labelledby="space-title">
            <div class="container space__grid">
                <div class="space__copy">
                    <x-section-heading number="04" :eyebrow="$sections['space']['eyebrow']" :title="$sections['space']['title']" id="space-title" />
                    <p class="prose" data-reveal>{{ $sections['space']['body'] }}</p>
                </div>
                @if ($sections['space']['image'])
                    <figure class="space__image space__image--main frame" data-reveal-image>
                        <x-picture :src="$sections['space']['image']" :srcset="$sections['space']['srcset']" sizes="(max-width: 1100px) 50vw, 30vw" :alt="$sections['space']['image_alt']" width="338" height="450" />
                    </figure>
                @endif
                @if (! empty($sections['space']['secondary_image']))
                    <figure class="space__image space__image--secondary frame" data-reveal-image data-parallax>
                        <x-picture :src="$sections['space']['secondary_image']" :alt="$sections['space']['secondary_image_alt']" width="338" height="450" />
                    </figure>
                @endif
            </div>
        </section>

        {{-- Ubicación y horarios --}}
        <section class="visit section section--paper" id="contacto" aria-labelledby="visit-title">
            <div class="container visit__grid">
                <div class="visit__info">
                    <x-section-heading number="05" :eyebrow="$sections['location']['eyebrow']" :title="$sections['location']['title']" id="visit-title" :lead="$sections['location']['body']" />

                    <dl class="visit__details" data-reveal>
                        <div class="visit__row">
                            <dt><x-ui-icon name="pin" /> Dirección</dt>
                            <dd>
                                @if ($settings['address'])
                                    {{ $settings['address'] }}@if ($settings['city']), {{ $settings['city'] }}@endif
                                @else
                                    Escribinos por Instagram y te contamos cómo llegar.
                                @endif
                            </dd>
                        </div>
                        <div class="visit__row">
                            <dt><x-ui-icon name="clock" /> Horarios</dt>
                            <dd>
                                <ul class="hours">
                                    @foreach ($settings['hours'] as $hour)
                                        <li><span>{{ $hour['days'] }}</span><span class="hours__leader" aria-hidden="true"></span><span>{{ $hour['time'] }}</span></li>
                                    @endforeach
                                </ul>
                            </dd>
                        </div>
                        @if ($settings['phone'])
                            <div class="visit__row">
                                <dt>Teléfono</dt>
                                <dd><a href="tel:{{ preg_replace('/[^\d+]/', '', $settings['phone']) }}">{{ $settings['phone'] }}</a></dd>
                            </div>
                        @endif
                    </dl>

                    <div class="visit__actions" data-reveal>
                        @if ($whatsappUrl)
                            <x-button :href="$whatsappUrl" icon="whatsapp" external>Escribinos por WhatsApp</x-button>
                        @elseif ($instagram)
                            <x-button :href="$instagram['url']" icon="instagram" external>Escribinos por Instagram</x-button>
                        @endif
                        @if ($settings['map_query'])
                            <x-button :href="'https://www.google.com/maps/search/?api=1&query='.rawurlencode($settings['map_query'])" variant="outline" icon="pin" external>Abrir en Google Maps</x-button>
                        @endif
                    </div>
                </div>

                <div class="visit__map frame" data-reveal-image>
                    @if ($settings['map_query'])
                        <iframe
                            title="Mapa de ubicación de MANINA"
                            src="https://www.google.com/maps?q={{ rawurlencode($settings['map_query']) }}&output=embed"
                            loading="lazy"
                            referrerpolicy="no-referrer-when-downgrade"
                            allowfullscreen
                        ></iframe>
                    @else
                        @if ($sections['space']['secondary_image'] ?? $sections['space']['image'])
                            <x-picture :src="$sections['space']['secondary_image'] ?? $sections['space']['image']" alt="Interior de MANINA" width="338" height="450" />
                        @endif
                    @endif
                </div>
            </div>
        </section>
    </main>

    <x-site-footer :settings="$settings" :section="$sections['footer']" />
@endsection
