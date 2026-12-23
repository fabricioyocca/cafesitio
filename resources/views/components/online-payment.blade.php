@props(['table', 'ownDebt', 'tableDebt', 'activeCheckout' => null])

@use('App\Support\Money')

@php
    $canPayOwn = $ownDebt > 0;
    $canPayTable = $tableDebt > $ownDebt;
    $scope = old('scope', $canPayOwn ? 'own' : 'table');
    $tip = old('tip', 'none');
@endphp

<section class="pay" aria-labelledby="pay-title">
    <h2 class="order-page__subtitle" id="pay-title">Pagar con Mercado Pago</h2>

    @if ($activeCheckout)
        <div class="pay__started">
            <p>Empezaste un pago de <strong>{{ Money::format($activeCheckout->totalCents()) }}</strong>. Si ya lo hiciste, comprobalo acá.</p>
            <a class="button button--solid pay__submit" href="{{ route('table.payment.show', ['table' => $table->token]) }}"><span class="button__label">Ya pagué, comprobar</span></a>
            <a class="text-button" href="{{ $activeCheckout->payment_url }}">Continuar ese pago</a>
        </div>
    @endif

    <form method="POST" action="{{ route('table.payment.store', ['table' => $table->token]) }}" data-submit-once data-payment-form>
        @csrf
        <input type="hidden" name="seen_own" value="{{ $ownDebt }}">
        <input type="hidden" name="seen_table" value="{{ $tableDebt }}">

        @if ($canPayOwn && $canPayTable)
            <fieldset class="options">
                <legend>¿Qué querés pagar?</legend>
                <label class="options__item"><input type="radio" name="scope" value="own" data-cents="{{ $ownDebt }}" @checked($scope === 'own')> Mi cuenta <span class="options__price">{{ Money::format($ownDebt) }}</span></label>
                <label class="options__item"><input type="radio" name="scope" value="table" data-cents="{{ $tableDebt }}" @checked($scope === 'table')> Toda la mesa <span class="options__price">{{ Money::format($tableDebt) }}</span></label>
            </fieldset>
        @else
            <input type="hidden" name="scope" value="{{ $canPayOwn ? 'own' : 'table' }}" data-cents="{{ $tableDebt }}">
            <p class="order-page__text">{{ $canPayOwn ? 'Vas a pagar tu cuenta' : 'Vas a pagar lo que falta de la mesa' }}: {{ Money::format($tableDebt) }}</p>
        @endif

        <fieldset class="options">
            <legend>Propina (opcional)</legend>
            <label class="options__item"><input type="radio" name="tip" value="none" @checked($tip === 'none')> Sin propina</label>
            @foreach (config('ordering.tip_percentages') as $percentage)
                <label class="options__item"><input type="radio" name="tip" value="{{ $percentage }}" @checked($tip === (string) $percentage)> {{ $percentage }} %</label>
            @endforeach
            <label class="options__item"><input type="radio" name="tip" value="other" @checked($tip === 'other')> Otro monto</label>
            <div data-other-tip>
                <label class="sr-only" for="tip_amount">Propina en pesos</label>
                <input class="pay__amount" id="tip_amount" type="number" name="tip_amount" min="0" max="{{ config('ordering.max_tip') }}" step="1" inputmode="numeric" placeholder="Propina en pesos" value="{{ old('tip_amount') }}" @error('tip_amount') aria-invalid="true" aria-describedby="tip-error" @enderror>
                @error('tip_amount')<p class="notice notice--error" id="tip-error" role="alert">{{ $message }}</p>@enderror
            </div>
        </fieldset>

        <p class="order-total"><span>Vas a pagar</span> <strong data-payment-total aria-live="polite">Lo vas a ver en Mercado Pago</strong></p>
        <button class="button button--solid pay__submit" type="submit"><span class="button__label">Pagar con Mercado Pago</span></button>
        <p class="order-page__hint">Pagás en la página de Mercado Pago. Nosotros no vemos los datos de tu tarjeta.</p>
    </form>
</section>
