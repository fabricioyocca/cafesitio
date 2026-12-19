@props(['href', 'variant' => 'solid', 'icon' => 'arrow', 'external' => false])

<a
    href="{{ $href }}"
    {{ $attributes->class(['button', 'button--'.$variant]) }}
    @if ($external) target="_blank" rel="noopener noreferrer" @endif
>
    <span class="button__label">{{ $slot }}</span>
    @if ($icon)
        <x-ui-icon :name="$icon" class="button__icon" />
    @endif
</a>
