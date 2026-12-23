@props(['products', 'reveal' => true, 'orderUrl' => null, 'showsRequests' => false])

{{-- orderUrl receives a product and returns where it is ordered, or null when it is not. --}}

@if (count($products))
    <div class="menu__grid" data-menu-grid>
        @foreach ($products as $product)
            <x-product-card :product="$product" :reveal="$reveal" :order-url="$orderUrl && isset($product['id']) ? $orderUrl($product) : null" :is-on-request="$showsRequests && ($product['takeaway_mode'] ?? null) === 'on_request'" />
        @endforeach
    </div>
    <p class="sr-only" role="status" data-menu-status></p>
@else
    <p class="empty-state">Estamos preparando la carta. Volvé pronto.</p>
@endif
