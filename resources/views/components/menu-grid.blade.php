@props(['products', 'reveal' => true, 'orderTable' => null])

@if (count($products))
    <div class="menu__grid" data-menu-grid>
        @foreach ($products as $product)
            <x-product-card :product="$product" :reveal="$reveal" :order-url="$orderTable && isset($product['id']) ? route('table.product', ['table' => $orderTable->token, 'product' => $product['id']]) : null" />
        @endforeach
    </div>
    <p class="sr-only" role="status" data-menu-status></p>
@else
    <p class="empty-state">Estamos preparando la carta. Volvé pronto.</p>
@endif
