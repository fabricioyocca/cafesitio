<x-filament-panels::page>
    <div class="payments" wire:poll.15s>
        <p>Lo que marques acá deja de poder pedirse hasta mañana, desde las mesas y para llevar. Vuelve solo al día siguiente.</p>
        @foreach ($categories as $category)
            <section aria-labelledby="category-{{ $category->id }}">
                <h2 class="board__title" id="category-{{ $category->id }}">{{ $category->name }}</h2>
                <ul class="payments__list">
                    @foreach ($category->products as $product)
                        @php($isSoldOut = $product->isSoldOut())
                        <li class="payment availability" wire:key="product-{{ $product->id }}-{{ (int) $isSoldOut }}">
                            <p class="payment__title">{{ $product->name }}@if ($isSoldOut) <span class="payment__void">· Agotado</span>@endif</p>
                            <button type="button" class="board__sound-button" wire:click="setSoldOut({{ $product->id }}, {{ $isSoldOut ? 'false' : 'true' }})" wire:loading.attr="disabled">
                                {{ $isSoldOut ? 'Volver a vender' : 'Se agotó' }}<span class="fi-sr-only"> {{ $product->name }}</span>
                            </button>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endforeach
    </div>
</x-filament-panels::page>
