@extends('layouts.app')

@use('App\Support\Money')
@use('App\Support\SiteContent')

@section('title', $product->name.' — '.$table->name())
@section('canonical', route('menu'))

@php
    $selected = array_map('intval', (array) old('options', []));
@endphp

@section('content')
    <x-menu-bar :settings="$settings" :table="$table" />

    <main class="order-page" id="main-content">
        <div class="container container--narrow">
            <a class="back-link" href="{{ route('table.menu', ['table' => $table->token]) }}#producto-{{ $product->id }}"><x-ui-icon name="arrow-left" /> Volver a la carta</a>

            @if ($product->image)
                <img class="order-page__photo" src="{{ SiteContent::imageUrl($product->image) }}" alt="{{ $product->image_alt }}" width="640" height="360">
            @endif

            <h1 class="order-page__title">{{ $product->name }}</h1>
            <p class="order-page__price">{{ Money::format(Money::toCents($product->price)) }}</p>
            <p class="order-page__text">{{ $product->description }}</p>

            <form method="POST" action="{{ route('table.cart.store', ['table' => $table->token, 'product' => $product]) }}" data-product-form data-base-price="{{ Money::toCents($product->price) }}" data-submit-once>
                @csrf

                @if ($errors->any())
                    <p class="notice notice--error" role="alert">{{ $errors->first() }}</p>
                @endif

                @if ($product->removableIngredients->isNotEmpty())
                    <fieldset class="options">
                        <legend>¿Le sacamos algo?</legend>
                        @foreach ($product->removableIngredients as $option)
                            <label class="options__item">
                                <input type="checkbox" name="options[]" value="{{ $option->id }}" @checked(in_array($option->id, $selected, true))>
                                <span>Sin {{ mb_strtolower($option->name) }}</span>
                            </label>
                        @endforeach
                    </fieldset>
                @endif

                @if ($product->extras->isNotEmpty())
                    <fieldset class="options">
                        <legend>¿Le sumamos algo?</legend>
                        @foreach ($product->extras as $option)
                            <label class="options__item">
                                <input type="checkbox" name="options[]" value="{{ $option->id }}" data-price="{{ Money::toCents($option->price) }}" @checked(in_array($option->id, $selected, true))>
                                <span>{{ $option->name }}</span>
                                <span class="options__price">+ {{ Money::format(Money::toCents($option->price)) }}</span>
                            </label>
                        @endforeach
                    </fieldset>
                @endif

                <div class="field">
                    <label for="note">Aclaración para la cocina <span class="field__hint">(opcional)</span></label>
                    <textarea id="note" name="note" rows="2" maxlength="140" placeholder="Ej.: más jamón que huevo">{{ old('note') }}</textarea>
                </div>

                <div class="field field--inline">
                    <label for="quantity">Cantidad</label>
                    <select id="quantity" name="quantity">
                        @foreach (range(1, config('ordering.max_quantity')) as $quantity)
                            <option value="{{ $quantity }}" @selected((int) old('quantity', 1) === $quantity)>{{ $quantity }}</option>
                        @endforeach
                    </select>
                </div>

                <button class="button button--solid order-page__submit" type="submit">
                    <span class="button__label">Agregar a mi pedido</span>
                    <span data-product-total></span>
                </button>
            </form>
        </div>
    </main>
@endsection
