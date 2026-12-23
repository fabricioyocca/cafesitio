{{-- Plays when the page dispatches "order-alert". Each device remembers whether it is on. --}}
<div
    class="board__sound"
    wire:ignore
    x-data="{
        isEnabled: localStorage.getItem('manina-sonido') === '1',
        context: null,
        start() {
            this.context ??= new AudioContext();
            this.context.resume();
        },
        toggle() {
            this.isEnabled = ! this.isEnabled;
            localStorage.setItem('manina-sonido', this.isEnabled ? '1' : '0');
            if (this.isEnabled) { this.start(); this.play(); }
        },
        play() {
            if (! this.context) { return; }
            [880, 1175].forEach((frequency, index) => {
                const start = this.context.currentTime + index * 0.22;
                const oscillator = this.context.createOscillator();
                const volume = this.context.createGain();
                oscillator.frequency.value = frequency;
                volume.gain.setValueAtTime(0.4, start);
                volume.gain.exponentialRampToValueAtTime(0.001, start + 0.5);
                oscillator.connect(volume).connect(this.context.destination);
                oscillator.start(start);
                oscillator.stop(start + 0.5);
            });
        },
    }"
    x-on:order-alert.window="isEnabled && play()"
    x-on:pointerdown.window.once="isEnabled && start()"
>
    <button type="button" class="board__sound-button" x-on:click="toggle()" x-bind:aria-pressed="isEnabled.toString()">
        <span x-text="isEnabled ? 'Sonido activado' : 'Activar sonido'">Activar sonido</span>
    </button>
</div>
