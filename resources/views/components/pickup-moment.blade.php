@props(['prefix', 'schedule', 'mode', 'required' => false])

<div class="pickup__moment">
    <div class="field">
        <label for="{{ $prefix }}_date">Día</label>
        <input id="{{ $prefix }}_date" type="date" name="{{ $prefix }}_date" min="{{ $schedule->earliest($mode)->toDateString() }}" max="{{ $schedule->latest($mode)->toDateString() }}" value="{{ old($prefix.'_date') }}" @required($required) @error($prefix.'_date') aria-invalid="true" aria-describedby="{{ $prefix }}-date-error" @enderror>
        @error($prefix.'_date') <p class="field__error" id="{{ $prefix }}-date-error">{{ $message }}</p> @enderror
    </div>
    <div class="field">
        <label for="{{ $prefix }}_time">Hora</label>
        <select id="{{ $prefix }}_time" name="{{ $prefix }}_time" @required($required) @error($prefix.'_time') aria-invalid="true" aria-describedby="{{ $prefix }}-time-error" @enderror>
            <option value="">Elegí</option>
            @foreach ($schedule->times() as $time)
                <option value="{{ $time }}" @selected(old($prefix.'_time') === $time)>{{ $time }}</option>
            @endforeach
        </select>
        @error($prefix.'_time') <p class="field__error" id="{{ $prefix }}-time-error">{{ $message }}</p> @enderror
    </div>
</div>
