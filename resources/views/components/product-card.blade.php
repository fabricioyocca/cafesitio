@props(['product', 'reveal' => true, 'orderUrl' => null, 'isOnRequest' => false])

@php($isSoldOut = ! $isOnRequest && ($product['sold_out_on'] ?? null) === App\Models\Product::today())

<article class="product-card" @if ($orderUrl) id="producto-{{ $product['id'] }}" @endif data-category="{{ $product['category'] }}" @if ($reveal) data-reveal @endif>
    <div class="product-card__media">
        @if ($product['image'])
            <x-picture :src="$product['image']" :srcset="$product['srcset'] ?? null" sizes="(max-width: 480px) 6.5rem, (max-width: 760px) 50vw, 25vw" :alt="$product['image_alt']" width="400" height="300" />
        @else
            <div class="product-card__placeholder" aria-hidden="true">
                <span>{{ mb_substr($product['name'], 0, 1) }}</span>
            </div>
        @endif
        <span class="product-card__category">{{ $product['category'] }}</span>
    </div>
    <div class="product-card__body">
        <div class="product-card__title-row">
            <h3 class="product-card__name">{{ $product['name'] }}</h3>
            <span class="product-card__leader" aria-hidden="true"></span>
            <p class="product-card__price"><span class="sr-only">Precio: </span>$&nbsp;{{ number_format((float) $product['price'], 0, ',', '.') }}</p>
        </div>
        <p class="product-card__description">{{ $product['description'] }}</p>
        @if ($isOnRequest)
            <p class="product-card__request">Por encargo</p>
        @endif
        @if ($isSoldOut)
            <p class="product-card__request">Agotado por hoy</p>
        @elseif ($orderUrl)
            <a class="product-card__order" href="{{ $orderUrl }}">Agregar<span class="sr-only"> {{ $product['name'] }}</span></a>
        @endif
    </div>
</article>
