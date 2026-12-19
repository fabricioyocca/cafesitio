@props(['number', 'eyebrow', 'title', 'id' => null, 'lead' => null])

<header {{ $attributes->class(['section-heading']) }}>
    <p class="section-heading__eyebrow" data-reveal>
        <span class="section-heading__number">{{ $number }}</span>
        <span class="section-heading__rule" aria-hidden="true"></span>
        <span>{{ $eyebrow }}</span>
    </p>
    <h2 class="section-heading__title" @if ($id) id="{{ $id }}" @endif data-reveal>{{ $title }}</h2>
    @if ($lead)
        <p class="section-heading__lead" data-reveal>{{ $lead }}</p>
    @endif
</header>
