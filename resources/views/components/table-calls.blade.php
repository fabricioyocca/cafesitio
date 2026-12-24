@props(['table', 'pendingCalls'])

@use('App\Enums\TableCallType')

<div class="table-calls" id="avisar">
    @foreach ([[TableCallType::Waiter, 'Llamar al mozo', 'Ya avisamos: el mozo va para tu mesa.'], [TableCallType::Bill, 'Pedir la cuenta', 'Ya avisamos: te llevan la cuenta.']] as [$type, $label, $done])
        @if ($pendingCalls->contains('type', $type))
            <p class="notice notice--success" role="status">{{ $done }}</p>
        @else
            <form method="POST" action="{{ route('table.call', ['table' => $table->token]) }}" data-submit-once>
                @csrf
                <button class="table-calls__button" type="submit" name="type" value="{{ $type->value }}">{{ $label }}</button>
            </form>
        @endif
    @endforeach
</div>
