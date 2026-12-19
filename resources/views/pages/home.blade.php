@extends('layouts.app')

@section('title', 'MANINA — Cocina y café')

@section('content')
    <header class="site-header" aria-label="Navegación principal">
        <a class="brand-wordmark" href="#inicio" aria-label="MANINA, inicio">
            <img src="{{ asset('assets/images/manina/logo.png') }}" alt="MANINA">
        </a>
        <nav class="main-nav" aria-label="Secciones">
            <a href="#manina">Manina</a>
            <a href="#espacio">Espacio</a>
            <a href="https://www.instagram.com/maninacocina/" target="_blank" rel="noopener noreferrer">Instagram</a>
        </nav>
    </header>

    <main id="main-content">
        <section class="hero" id="inicio" aria-labelledby="hero-title">
            <div class="hero-logo reveal-logo">
                <img src="{{ asset('assets/images/manina/logo.png') }}" alt="Logotipo MANINA">
            </div>
            <p class="hero-kicker reveal-item">Cocina · Café · Repostería</p>
            <h1 class="hero-title reveal-item" id="hero-title">Un lugar para<br>quedarse.</h1>
            <a class="hero-scroll reveal-item" href="#cafe" aria-label="Descubrir MANINA">
                <span>Descubrir</span>
                <span aria-hidden="true">↓</span>
            </a>
        </section>

        <section
            class="coffee-scene"
            id="cafe"
            aria-labelledby="coffee-scene-title"
            data-frame-sequence
            data-frame-count="24"
            data-frame-prefix="{{ asset('assets/3d/coffee/coffee_') }}"
        >
            <div class="coffee-scene__stage" data-frame-stage>
                <div class="coffee-scene__visual">
                    <img
                        class="coffee-scene__fallback"
                        data-frame-fallback
                        src="{{ asset('assets/3d/coffee/coffee_0024.png') }}"
                        alt=""
                        loading="lazy"
                        decoding="async"
                    >
                    <canvas class="coffee-scene__canvas" id="coffee-sequence-canvas" data-frame-canvas aria-hidden="true" hidden></canvas>
                </div>
                <div class="coffee-scene__copy">
                    <p class="section-index">01 — Café en movimiento</p>
                    <h2 class="coffee-scene__title" id="coffee-scene-title">Del grano<br>a la taza.</h2>
                </div>
                <div class="coffee-scene__controls">
                    <p class="coffee-scene__hint" aria-hidden="true">Desplázate para descubrir</p>
                    <button
                        class="coffee-scene__toggle"
                        type="button"
                        data-frame-toggle
                        aria-controls="coffee-sequence-canvas"
                        aria-pressed="false"
                        hidden
                    >Pausar secuencia</button>
                </div>
            </div>
            <p class="sr-only">Secuencia 3D de café, taza y granos renderizada en Blender.</p>
        </section>

        <section class="identity" id="manina" aria-labelledby="identity-title">
            <div class="identity-copy">
                <p class="section-index">01 — Manina</p>
                <h2 class="section-title reveal-item" id="identity-title">Hecho para<br>compartir.</h2>
                <p class="section-lead reveal-item">
                    Cocina diaria, café y momentos alrededor de una mesa.
                </p>
            </div>
            <figure class="identity-image parallax-image">
                <img src="{{ asset('assets/images/manina/instagram-grid.png') }}" alt="Selección de imágenes de MANINA">
            </figure>
        </section>

        <section class="space" id="espacio" aria-labelledby="space-title">
            <div class="space-heading">
                <p class="section-index">02 — El espacio</p>
                <h2 class="section-title reveal-item" id="space-title">Calidez en<br>cada rincón.</h2>
            </div>
            <div class="space-gallery">
                <figure class="space-card space-card-tall parallax-image">
                    <img src="{{ asset('assets/images/manina/interior-1.png') }}" alt="Interior de la cafetería MANINA con mostrador y luminarias">
                </figure>
                <figure class="space-card space-card-wide parallax-image">
                    <img src="{{ asset('assets/images/manina/interior-2.png') }}" alt="Mesas y estantería interior de MANINA">
                </figure>
            </div>
        </section>
    </main>

    <footer class="site-footer">
        <img class="footer-logo" src="{{ asset('assets/images/manina/logo.png') }}" alt="MANINA">
        <a href="https://www.instagram.com/maninacocina/" target="_blank" rel="noopener noreferrer">@maninacocina</a>
    </footer>
@endsection
