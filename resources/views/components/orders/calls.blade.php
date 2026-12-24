@props(['calls', 'url' => null])

@if ($calls->isNotEmpty())
    <ul class="board__calls" role="status">
        @foreach ($calls as $call)
            <li wire:key="call-{{ $call->id }}">
                <span><strong>{{ $call->session->table->name() }}</strong> {{ $call->description() }} · {{ $call->guest->name }} · {{ $call->created_at->timezone(config('ordering.timezone'))->format('H:i') }}</span>
                @if ($url)
                    <a href="{{ $url }}">Ver mesas</a>
                @else
                    <button type="button" class="board__sound-button" wire:click="attendCall({{ $call->id }})" wire:loading.attr="disabled">Atendido<span class="fi-sr-only"> {{ $call->session->table->name() }}</span></button>
                @endif
            </li>
        @endforeach
    </ul>
@endif
