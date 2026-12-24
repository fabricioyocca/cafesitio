@extends('layouts.app')

@section('title', $product->name.' — Para llevar')
@section('canonical', route('takeaway.menu'))

@section('content')
    <x-menu-bar :settings="$settings" context="Para llevar" />

    <main class="order-page" id="main-content">
        <div class="container container--narrow">
            <x-product-form :is-takeaway="true" :product="$product" :action="route('takeaway.cart.store', ['product' => $product])" :back-url="route('takeaway.menu')" />
        </div>
    </main>
@endsection
