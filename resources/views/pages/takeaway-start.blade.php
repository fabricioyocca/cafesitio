@extends('layouts.app')

@section('title', 'Para llevar — MANINA')
@section('description', 'Pedí para llevar en MANINA: elegí la sucursal donde querés retirar.')
@section('canonical', route('takeaway.start'))

@section('content')
    <x-menu-bar :settings="$settings" context="Para llevar" />

    <main class="menu-page" id="main-content">
        <div class="container">
            <h1 class="menu-page__title">¿Dónde lo retirás?</h1>

            @if ($branches->isEmpty())
                <p class="notice notice--error" role="alert">En este momento no estamos tomando pedidos para llevar. Probá más tarde.</p>
            @else
                <p class="order-page__text">Elegí la sucursal. Tu pedido se prepara y se retira ahí.</p>
                <ul class="branch-list">
                    @foreach ($branches as $branch)
                        <li>
                            <a class="branch-list__item" href="{{ route('takeaway.menu', ['branch' => $branch->slug]) }}">
                                <span class="branch-list__name">{{ $branch->name }}</span>
                                <span class="branch-list__address">{{ $branch->fullAddress() }}</span>
                                @unless ($branch->accepts_takeaway)
                                    <span class="branch-list__address">Ahora no está tomando pedidos para llevar</span>
                                @endunless
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </main>
@endsection
