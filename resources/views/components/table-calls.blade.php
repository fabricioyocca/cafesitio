@props(['table', 'pendingCalls'])

@use('App\Enums\PaymentMethod')
@use('App\Enums\TableCallType')

@php($url = route('table.call', ['table' => $table->token]))

<div class="table-calls" id="avisar">
    @if ($pendingCalls->contains('type', TableCallType::Waiter))
        <p class="notice notice--success" role="status">Ya avisamos: el mozo va para tu mesa.</p>
    @else
        <form method="POST" action="{{ $url }}" data-submit-once>
            @csrf
            <button class="table-calls__button" type="submit" name="type" value="waiter">Llamar al mozo</button>
        </form>
    @endif

    @if ($pendingCalls->contains('type', TableCallType::Bill))
        <p class="notice notice--success" role="status">Ya avisamos: te llevan la cuenta.</p>
    @else
        <details class="table-calls__bill" @if ($errors->hasAny(['payment_method', 'cash_amount'])) open @endif>
            <summary class="table-calls__button">Pedir la cuenta</summary>
            <form method="POST" action="{{ $url }}" data-submit-once>
                @csrf
                <input type="hidden" name="type" value="bill">
                <fieldset class="options">
                    <legend>¿Cómo vas a pagar?</legend>
                    @foreach (PaymentMethod::atTheCounter() as $value => $label)
                        <label class="options__item"><input type="radio" name="payment_method" value="{{ $value }}" @checked(old('payment_method') === $value)> {{ $label }}</label>
                    @endforeach
                    <label class="options__item"><input type="radio" name="payment_method" value="" @checked(! old('payment_method'))> Todavía no sé, o con varios medios</label>
                </fieldset>
                <div class="field table-calls__cash">
                    <label for="cash_amount">¿Con cuánto vas a pagar? <span class="field__hint">(opcional, para llevarte el vuelto)</span></label>
                    <input id="cash_amount" name="cash_amount" type="number" inputmode="numeric" min="1" max="99999999" step="1" placeholder="20000" value="{{ old('cash_amount') }}" @error('cash_amount') aria-invalid="true" aria-describedby="cash-amount-error" @enderror>
                    @error('cash_amount') <p class="field__error" id="cash-amount-error">{{ $message }}</p> @enderror
                </div>
                <button class="button button--solid" type="submit"><span class="button__label">Pedir la cuenta</span></button>
            </form>
        </details>
    @endif
</div>
