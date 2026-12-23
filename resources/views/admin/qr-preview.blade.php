<div style="display: grid; justify-items: center; gap: .75rem;">
    <img src="{{ $qr }}" alt="Código QR de {{ $table->name() }}" style="width: 16rem; max-width: 100%; background: #fff; border-radius: .5rem;">
    <a href="{{ $table->menuUrl() }}" target="_blank" rel="noopener noreferrer" style="overflow-wrap: anywhere; text-align: center; text-decoration: underline;">{{ $table->menuUrl() }}</a>
</div>
