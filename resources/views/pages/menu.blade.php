@extends('layouts.app')

@section('title', $table ? $table->name().' — Carta de MANINA' : 'Carta — MANINA')
@section('description', 'La carta de MANINA: café de especialidad, pastelería y cocina, con precios actualizados.')
@section('canonical', route('menu'))

@section('content')
    <header class="menu-bar">
        <div class="container menu-bar__inner">
            <img class="menu-bar__logo" src="{{ $settings['logo'] ?? asset('assets/images/manina/web/logo-ink.webp') }}" alt="MANINA" width="525" height="135">
            @if ($table)
                <p class="menu-bar__table"><strong>{{ $table->name() }}</strong> <span>{{ $table->sector }}</span></p>
            @else
                <a class="menu-bar__link" href="{{ route('home') }}">Ver el sitio</a>
            @endif
        </div>
    </header>

    <main class="menu-page" id="main-content">
        <div class="container">
            <h1 class="menu-page__title">La carta</h1>
            <x-menu-filters :categories="$categories" class="menu-page__filters" />
            <x-menu-grid :products="$products" :reveal="false" />
        </div>
    </main>
@endsection
