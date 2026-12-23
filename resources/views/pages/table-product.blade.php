@extends('layouts.app')

@section('title', $product->name.' — '.$table->name())
@section('canonical', route('menu'))

@section('content')
    <x-menu-bar :settings="$settings" :table="$table" />

    <main class="order-page" id="main-content">
        <div class="container container--narrow">
            <x-product-form :product="$product" :action="route('table.cart.store', ['table' => $table->token, 'product' => $product])" :back-url="route('table.menu', ['table' => $table->token])" />
        </div>
    </main>
@endsection
