@props(['src', 'alt', 'width' => null, 'height' => null, 'srcset' => null, 'sizes' => null, 'eager' => false])

<img
    src="{{ asset($src) }}"
    alt="{{ $alt }}"
    @if ($srcset) srcset="{{ $srcset }}" sizes="{{ $sizes ?? '100vw' }}" @endif
    @if ($width) width="{{ $width }}" @endif
    @if ($height) height="{{ $height }}" @endif
    loading="{{ $eager ? 'eager' : 'lazy' }}"
    @if ($eager) fetchpriority="high" @endif
    decoding="async"
    {{ $attributes }}
>
