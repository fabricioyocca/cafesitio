@extends('layouts.app')

@use('App\Support\CartLine')
@use('App\Support\Money')

@section('title', 'Mi pedido — '.$table->name())
@section('canonical', route('menu'))

@php
    $cartTotal = $lines->sum(fn (CartLine $line): int => $line->totalCents());
    $maxQuantity = config('ordering.max_quantity');
@endphp

@section('content')
    <x-menu-bar :settings="$settings" :table="$table" />

    <main class="order-page" id="main-content">
        <div class="container container--narrow">
            <a class="back-link" href="{{ route('table.menu', ['table' => $table->token]) }}"><x-ui-icon name="arrow-left" /> Seguir viendo la carta</a>
            <h1 class="order-page__title">Mi pedido</h1>

            @if (session('order_placed'))
                <p class="notice notice--success" role="status">{{ session('order_placed') }}</p>
            @endif
            @if (session('order_error') && ($lines->isNotEmpty() || $orders->isEmpty()))
                <p class="notice notice--error" role="alert">{{ session('order_error') }}</p>
            @endif
            @if ($hasUnavailableLines)
                <p class="notice notice--error" role="alert">Sacamos de tu pedido algo que ya no está disponible como lo habías elegido.</p>
            @endif

            @if ($lines->isNotEmpty())
                <section aria-labelledby="cart-title">
                    <h2 class="order-page__subtitle" id="cart-title">Para enviar</h2>
                    @foreach ($lines as $line)
                        <x-order-line :name="$line->product->name" :quantity="$line->quantity" :removed="$line->removedIngredients()" :extras="$line->extras()" :note="$line->note" :total-cents="$line->totalCents()">
                            <div class="order-line__actions">
                                <form class="stepper" method="POST" action="{{ route('table.cart.update', ['table' => $table->token, 'line' => $line->key]) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" name="quantity" value="{{ $line->quantity - 1 }}" aria-label="Quitar uno de {{ $line->product->name }}" @disabled($line->quantity <= 1)>−</button>
                                    <span aria-hidden="true">{{ $line->quantity }}</span>
                                    <button type="submit" name="quantity" value="{{ $line->quantity + 1 }}" aria-label="Sumar uno de {{ $line->product->name }}" @disabled($line->quantity >= $maxQuantity)>+</button>
                                </form>
                                <form method="POST" action="{{ route('table.cart.destroy', ['table' => $table->token, 'line' => $line->key]) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button class="text-button" type="submit">Eliminar<span class="sr-only"> {{ $line->product->name }}</span></button>
                                </form>
                            </div>
                        </x-order-line>
                    @endforeach

                    <form method="POST" action="{{ route('table.order.store', ['table' => $table->token]) }}" data-submit-once>
                        @csrf
                        <input type="hidden" name="seen_total" value="{{ $cartTotal }}">
                        <p class="order-total"><span>Total</span> <strong>{{ Money::format($cartTotal) }}</strong></p>
                        <button class="button button--solid order-page__submit" type="submit"><span class="button__label">Enviar a la cocina</span></button>
                        <p class="order-page__hint">Pagás al final. Una vez enviado, los cambios se piden al personal.</p>
                    </form>
                </section>
            @elseif ($orders->isEmpty() && $tableDebt === 0)
                <p class="empty-state">Todavía no elegiste nada.</p>
            @endif

            @if ($orders->isNotEmpty())
                <section class="account" aria-labelledby="account-title">
                    <h2 class="order-page__subtitle" id="account-title">Mi cuenta</h2>
                    @foreach ($orders as $order)
                        <h3 class="account__order">Pedido {{ $order->displayNumber() }}@if ($order->isPaid()) · Pagado @endif</h3>
                        @foreach ($order->items as $item)
                            <x-order-line :name="$item->name" :quantity="$item->quantity" :removed="$item->removed_ingredients" :extras="$item->extras" :note="$item->note" :total-cents="$item->totalCents()" />
                        @endforeach
                    @endforeach
                    <p class="order-total"><span>Total a pagar</span> <strong>{{ Money::format($ownDebt) }}</strong></p>
                    <p class="order-page__hint">{{ match (true) { $ownDebt === 0 => 'Tu cuenta está paga. ¡Gracias!', $canPayOnline => 'Cuando termines, pagá desde acá o pedile la cuenta al personal.', default => 'Cuando termines, pedile la cuenta al personal.' } }}</p>
                </section>
            @endif

            <div id="pagar">
                @if (session('payment_notice'))
                    <p class="notice notice--success" role="status">{{ session('payment_notice') }}</p>
                @endif
                @if (session('payment_error'))
                    <p class="notice notice--error" role="alert">{{ session('payment_error') }}</p>
                @endif
                @if ($canPayOnline && $tableDebt > 0)
                    <x-online-payment :table="$table" :own-debt="$ownDebt" :table-debt="$tableDebt" :active-checkout="$activeCheckout" />
                @endif
            </div>
        </div>
    </main>
@endsection
