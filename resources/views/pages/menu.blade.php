@extends('layouts.app')

@section('title', $table ? $table->name().' — Carta de MANINA' : 'Carta — MANINA')
@section('description', 'La carta de MANINA: café de especialidad, pastelería y cocina, con precios actualizados.')
@section('canonical', route('menu'))

@php
    $cartCount = $cartLines->sum('quantity');
    $cartTotal = $cartLines->sum(fn (App\Support\CartLine $line): int => $line->totalCents());
@endphp

@section('content')
    <x-menu-bar :settings="$settings" :table="$table" />

    <main class="menu-page" id="main-content">
        <div class="container">
            <h1 class="menu-page__title">{{ $guest ? "Hola, {$guest->name}" : 'La carta' }}</h1>

            @if (! $table && ($settings['accepts_takeaway'] ?? true))
                <p class="menu-page__takeaway"><x-button :href="route('takeaway.start')" variant="outline">Pedir para llevar</x-button></p>
            @endif

            @if (session('table_notice'))
                <p class="notice" role="status">{{ session('table_notice') }}</p>
            @endif

            @if ($table && ! $guest)
                <form class="table-join" method="POST" action="{{ route('table.join', ['table' => $table->token]) }}" novalidate data-submit-once>
                    @csrf
                    <h2 class="table-join__title">Pedí desde tu mesa</h2>
                    <p class="table-join__text">El personal te da un código de 4 números. Tu pedido es privado: solo se ve en este celular.</p>
                    <div class="table-join__fields">
                        <div class="field">
                            <label for="join-name">Tu nombre</label>
                            <input id="join-name" name="name" type="text" maxlength="40" autocomplete="given-name" value="{{ old('name') }}" required @error('name') aria-invalid="true" aria-describedby="join-name-error" @enderror>
                            @error('name') <p class="field__error" id="join-name-error">{{ $message }}</p> @enderror
                        </div>
                        <div class="field">
                            <label for="join-code">Código</label>
                            <input id="join-code" name="code" type="text" inputmode="numeric" pattern="[0-9]{4}" maxlength="4" autocomplete="off" required @error('code') aria-invalid="true" aria-describedby="join-code-error" @enderror>
                            @error('code') <p class="field__error" id="join-code-error" role="alert">{{ $message }}</p> @enderror
                        </div>
                        <button class="button button--solid" type="submit"><span class="button__label">Empezar a pedir</span></button>
                    </div>
                </form>
            @endif

            @if ($guest)
                <x-table-calls :table="$table" :pending-calls="$pendingCalls" />
            @endif

            <x-menu-filters :categories="$categories" class="menu-page__filters" />
            <x-menu-grid :products="$products" :reveal="false" :order-url="$guest ? fn (array $product): string => route('table.product', ['table' => $table->token, 'product' => $product['id']]) : null" />
        </div>
    </main>

    @if ($guest)
        <div class="order-bar">
            <a class="order-bar__link" href="{{ route('table.cart', ['table' => $table->token]) }}">
                @if ($cartCount)
                    <span>Ver mi pedido ({{ $cartCount }})</span>
                    <strong>{{ App\Support\Money::format($cartTotal) }}</strong>
                @else
                    <span>Mi cuenta</span>
                    <x-ui-icon name="arrow" />
                @endif
            </a>
        </div>
    @endif
@endsection
