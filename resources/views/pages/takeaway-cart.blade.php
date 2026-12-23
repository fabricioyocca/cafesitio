@extends('layouts.app')

@use('App\Enums\TakeawayMode')
@use('App\Support\CartLine')
@use('App\Support\Money')

@section('title', 'Mi pedido para llevar — MANINA')
@section('canonical', route('takeaway.menu'))

@php
    $total = fn ($lines): int => $lines->sum(fn (CartLine $line): int => $line->totalCents());
    $isOpen = $schedule->isOpen();
    $when = old('when', $isOpen ? 'asap' : 'scheduled');
    $isBlocked = ! $isAccepting || ($prepaid->isNotEmpty() && ! $canPayOnline);
@endphp

@section('content')
    <x-menu-bar :settings="$settings" context="Para llevar" />

    <main class="order-page" id="main-content">
        <div class="container container--narrow">
            <a class="back-link" href="{{ route('takeaway.menu') }}"><x-ui-icon name="arrow-left" /> Seguir viendo la carta</a>
            <h1 class="order-page__title">Mi pedido para llevar</h1>

            @if (session('order_error'))
                <p class="notice notice--error" role="alert">{{ session('order_error') }}</p>
            @endif
            @if ($hasUnavailableLines)
                <p class="notice notice--error" role="alert">Sacamos de tu pedido algo que ya no está disponible como lo habías elegido.</p>
            @endif

            @foreach ([['Se prepara en el momento', 'Se paga antes con Mercado Pago.', $prepaid], ['Por encargo', 'Lo confirmamos nosotros y se paga al retirar.', $requested]] as [$title, $hint, $lines])
                @if ($lines->isNotEmpty())
                    <section>
                        <h2 class="order-page__subtitle">{{ $title }}</h2>
                        <p class="order-page__text">{{ $hint }}</p>
                        @foreach ($lines as $line)
                            <x-cart-line :line="$line" :update-url="route('takeaway.cart.update', ['line' => $line->key])" :destroy-url="route('takeaway.cart.destroy', ['line' => $line->key])" />
                        @endforeach
                        <p class="order-total"><span>{{ $lines === $prepaid ? 'Pagás ahora' : 'Pagás al retirar' }}</span> <strong>{{ Money::format($total($lines)) }}</strong></p>
                    </section>
                @endif
            @endforeach

            @if ($prepaid->isEmpty() && $requested->isEmpty())
                <p class="empty-state">Todavía no elegiste nada.</p>
            @elseif (! $isAccepting)
                <p class="notice notice--error" role="alert">En este momento no estamos tomando pedidos para llevar. Probá más tarde.</p>
            @elseif ($isBlocked)
                <p class="notice notice--error" role="alert">Ahora no podemos cobrar por la web lo que se prepara en el momento. Dejá solo los encargos o acercate al local.</p>
            @else
                <form method="POST" action="{{ route('takeaway.store') }}" data-submit-once>
                    @csrf
                    <input type="hidden" name="seen_total" value="{{ $total($prepaid) + $total($requested) }}">

                    @if ($prepaid->isNotEmpty())
                        <fieldset class="pickup">
                            <legend>¿Cuándo lo retirás?</legend>
                            <label class="options__item"><input type="radio" name="when" value="asap" @checked($when === 'asap') @disabled(! $isOpen)> Lo antes posible <span class="options__price">{{ $isOpen ? 'unos '.config('ordering.takeaway.preparation_minutes').' min' : 'cocina cerrada' }}</span></label>
                            <label class="options__item"><input type="radio" name="when" value="scheduled" @checked($when === 'scheduled')> Elegir día y hora</label>
                            <div data-shown-when="scheduled"><x-pickup-moment prefix="prepaid" :schedule="$schedule" :mode="TakeawayMode::Prepaid" /></div>
                        </fieldset>
                    @endif

                    @if ($requested->isNotEmpty())
                        <fieldset class="pickup">
                            <legend>¿Cuándo retirás el encargo?</legend>
                            <p class="order-page__text">Con al menos {{ config('ordering.takeaway.request_notice_hours') }} horas de anticipación.</p>
                            <x-pickup-moment prefix="request" :schedule="$schedule" :mode="TakeawayMode::OnRequest" :required="true" />
                        </fieldset>
                    @endif

                    <fieldset class="pickup">
                        <legend>¿Quién lo retira?</legend>
                        <div class="field">
                            <label for="name">Tu nombre</label>
                            <input id="name" name="name" type="text" maxlength="40" autocomplete="name" value="{{ old('name') }}" required @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                            @error('name') <p class="field__error" id="name-error">{{ $message }}</p> @enderror
                        </div>
                        <div class="field">
                            <label for="phone">Teléfono con WhatsApp <span class="field__hint">(con código de área)</span></label>
                            <input id="phone" name="phone" type="tel" maxlength="20" autocomplete="tel" placeholder="385 412 3456" value="{{ old('phone') }}" required @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror>
                            @error('phone') <p class="field__error" id="phone-error">{{ $message }}</p> @enderror
                        </div>
                        <p class="order-page__hint">Lo usamos solo para avisarte sobre este pedido.</p>
                    </fieldset>

                    <button class="button button--solid order-page__submit" type="submit"><span class="button__label">{{ $prepaid->isNotEmpty() ? 'Continuar al pago' : 'Enviar el encargo' }}</span></button>
                </form>
            @endif
        </div>
    </main>
@endsection
