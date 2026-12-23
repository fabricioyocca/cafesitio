@extends('layouts.app')

@use('App\Enums\OrderStatus')
@use('App\Support\Money')

@section('title', 'Mi pedido para llevar — MANINA')
@section('canonical', route('takeaway.menu'))

@section('content')
    <x-menu-bar :settings="$settings" context="Para llevar" />

    <main class="order-page" id="main-content">
        <div class="container container--narrow">
            <h1 class="order-page__title">Hola, {{ $takeaway->name }}</h1>
            <p class="order-page__text">Guardá esta página para volver a ver tu pedido. No compartas el enlace: quien lo tenga puede verlo.</p>

            @foreach ($orders as $order)
                <section class="takeaway-order" aria-labelledby="order-{{ $order->id }}">
                    <h2 class="order-page__subtitle" id="order-{{ $order->id }}">Pedido {{ $order->displayNumber() }}</h2>
                    <p class="takeaway-order__state" role="status">{{ match (true) {
                        $order->status === OrderStatus::Cancelled => 'No se va a preparar'.($order->cancel_reason ? ": {$order->cancel_reason}" : ''),
                        $order->status === OrderStatus::AwaitingPayment => 'Falta el pago: lo empezamos a preparar cuando se confirme.',
                        $order->status === OrderStatus::Requested => 'Recibimos tu encargo. Te avisamos por WhatsApp o teléfono si lo podemos hacer.',
                        $order->status === OrderStatus::Delivered => 'Entregado. ¡Gracias!',
                        $order->isPaid() => 'Pagado. Decí tu nombre y el número de pedido al retirar.',
                        default => 'Encargo confirmado. Lo pagás al retirar.',
                    } }}</p>
                    @unless ($order->status === OrderStatus::Cancelled || $order->status === OrderStatus::Delivered)
                        <p class="order-page__text">Retiro: {{ $order->pickup_at ? $order->pickupLabel() : 'lo antes posible, unos '.config('ordering.takeaway.preparation_minutes').' minutos después del pago' }}</p>
                    @endunless
                    @foreach ($order->items as $item)
                        <x-order-line :name="$item->name" :quantity="$item->quantity" :removed="$item->removed_ingredients" :extras="$item->extras" :note="$item->note" :total-cents="$item->totalCents()" />
                    @endforeach
                    <p class="order-total"><span>Total</span> <strong>{{ Money::format(Money::toCents($order->total)) }}</strong></p>
                </section>
            @endforeach

            <div id="pagar">
                @if (session('payment_notice'))
                    <p class="notice notice--success" role="status">{{ session('payment_notice') }}</p>
                @endif
                @if (session('payment_error'))
                    <p class="notice notice--error" role="alert">{{ session('payment_error') }}</p>
                @endif
                @if ($debt > 0 && $isInTime)
                    <x-online-payment :pay-url="route('takeaway.payment.store', ['takeaway' => $takeaway->token])" :check-url="route('takeaway.payment.show', ['takeaway' => $takeaway->token])" :own-debt="$debt" :table-debt="$debt" :active-checkout="$activeCheckout" />
                @elseif ($debt > 0)
                    <p class="notice notice--error" role="alert">Ya no llegamos a tener listo este pedido para esa hora. Armalo de nuevo y elegí otro horario.</p>
                @endif
            </div>

            <p class="menu-page__takeaway"><x-button :href="route('takeaway.menu')" variant="outline">Hacer otro pedido</x-button></p>
        </div>
    </main>
@endsection
