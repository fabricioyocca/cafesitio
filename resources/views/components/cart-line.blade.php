@props(['line', 'updateUrl', 'destroyUrl'])

<x-order-line :name="$line->product->name" :quantity="$line->quantity" :removed="$line->removedIngredients()" :extras="$line->extras()" :note="$line->note" :total-cents="$line->totalCents()">
    <div class="order-line__actions">
        <form class="stepper" method="POST" action="{{ $updateUrl }}">
            @csrf
            @method('PATCH')
            <button type="submit" name="quantity" value="{{ $line->quantity - 1 }}" aria-label="Quitar uno de {{ $line->product->name }}" @disabled($line->quantity <= 1)>−</button>
            <span aria-hidden="true">{{ $line->quantity }}</span>
            <button type="submit" name="quantity" value="{{ $line->quantity + 1 }}" aria-label="Sumar uno de {{ $line->product->name }}" @disabled($line->quantity >= config('ordering.max_quantity'))>+</button>
        </form>
        <form method="POST" action="{{ $destroyUrl }}">
            @csrf
            @method('DELETE')
            <button class="text-button" type="submit">Eliminar<span class="sr-only"> {{ $line->product->name }}</span></button>
        </form>
    </div>
</x-order-line>
