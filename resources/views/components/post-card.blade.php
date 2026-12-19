@props(['post'])

@php($publishedAt = \Illuminate\Support\Carbon::parse($post['published_at']))

<article class="post-card" data-reveal>
    <div class="post-card__media">
        @if ($post['image'])
            <x-picture :src="$post['image']" :srcset="$post['srcset'] ?? null" sizes="(max-width: 900px) 7.5rem, 33vw" :alt="$post['image_alt']" width="400" height="480" />
        @endif
    </div>
    <div class="post-card__body">
        <time class="post-card__date" datetime="{{ $publishedAt->toDateString() }}">
            {{ $publishedAt->translatedFormat('j \\d\\e F, Y') }}
        </time>
        <h3 class="post-card__title">{{ $post['title'] }}</h3>
        <p class="post-card__excerpt">{{ $post['excerpt'] }}</p>
    </div>
</article>
