@props(['order'])

<ul class="ticket__items">
    @foreach ($order->items as $item)
        <li class="ticket__item">
            <p class="ticket__product"><strong>{{ $item->quantity }} ×</strong> {{ $item->name }}</p>
            @foreach ($item->removed_ingredients as $ingredient)
                <p class="ticket__change ticket__change--without">SIN {{ $ingredient }}</p>
            @endforeach
            @foreach ($item->extras as $extra)
                <p class="ticket__change ticket__change--with">CON {{ $extra['name'] }}</p>
            @endforeach
            @if ($item->note)
                <p class="ticket__note">{{ $item->note }}</p>
            @endif
        </li>
    @endforeach
</ul>
