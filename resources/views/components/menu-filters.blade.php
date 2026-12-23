@props(['categories'])

@if (count($categories) > 1)
    <div {{ $attributes->class(['menu-filters']) }} role="group" aria-label="Filtrar la carta por categoría" data-menu-filters>
        <button class="menu-filters__button" type="button" aria-pressed="true" data-filter="*">Todo</button>
        @foreach ($categories as $category)
            <button class="menu-filters__button" type="button" aria-pressed="false" data-filter="{{ $category }}">{{ $category }}</button>
        @endforeach
    </div>
@endif
