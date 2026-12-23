@props(['name', 'quantity', 'removed', 'extras', 'note', 'totalCents'])

<div class="order-line">
    <div class="order-line__row">
        <p class="order-line__name">{{ $quantity }} × {{ $name }}</p>
        <p class="order-line__total">{{ App\Support\Money::format($totalCents) }}</p>
    </div>
    @if ($removed || $extras)
        <ul class="order-line__changes">
            @foreach ($removed as $ingredient)
                <li>Sin {{ mb_strtolower($ingredient) }}</li>
            @endforeach
            @foreach ($extras as $extra)
                <li>Con {{ mb_strtolower($extra['name']) }}</li>
            @endforeach
        </ul>
    @endif
    @if ($note)
        <p class="order-line__note">«{{ $note }}»</p>
    @endif
    {{ $slot }}
</div>
