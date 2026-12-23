@extends('layouts.app')

@use('App\Support\CartLine')
@use('App\Support\Money')

@section('title', 'Para llevar — MANINA')
@section('description', 'Pedí para llevar en MANINA: café y cocina listos para retirar, y pastelería por encargo.')
@section('canonical', route('takeaway.menu'))

@php
    $orderUrl = fn (array $product): ?string => ($product['takeaway_mode'] ?? null) === 'unavailable'
        ? null
        : route('takeaway.product', ['product' => $product['id']]);
@endphp

@section('content')
    <x-menu-bar :settings="$settings" context="Para llevar" />

    <main class="menu-page" id="main-content">
        <div class="container">
            <h1 class="menu-page__title">Para llevar</h1>
            <p class="order-page__text">Lo que se prepara en el momento se paga antes con Mercado Pago. Lo que dice «Por encargo» lo confirmamos nosotros y se paga al retirar.</p>

            @if (session('takeaway_notice'))
                <p class="notice" role="status">{{ session('takeaway_notice') }}</p>
            @endif
            @unless ($isAccepting)
                <p class="notice notice--error" role="alert">En este momento no estamos tomando pedidos para llevar. Probá más tarde.</p>
            @endunless

            <x-menu-filters :categories="$categories" class="menu-page__filters" />
            <x-menu-grid :products="$products" :reveal="false" :order-url="$isAccepting ? $orderUrl : null" :shows-requests="true" />
        </div>
    </main>

    @if ($cartLines->isNotEmpty())
        <div class="order-bar">
            <a class="order-bar__link" href="{{ route('takeaway.cart') }}">
                <span>Ver mi pedido ({{ $cartLines->sum('quantity') }})</span>
                <strong>{{ Money::format($cartLines->sum(fn (CartLine $line): int => $line->totalCents())) }}</strong>
            </a>
        </div>
    @endif
@endsection
