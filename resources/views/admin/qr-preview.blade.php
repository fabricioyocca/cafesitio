<div style="display: grid; justify-items: center; gap: .75rem;">
    @if ($table->openSession)
        <p style="text-align: center;">Código para los clientes<br><strong style="font-size: 2rem; letter-spacing: .15em;">{{ $table->openSession->code }}</strong></p>
    @else
        <p style="text-align: center;"><strong>Mesa cerrada.</strong> Abrila desde el panel de pedidos para obtener el código: sin él, los clientes solo pueden ver la carta.</p>
    @endif
    <img src="{{ $qr }}" alt="Código QR de {{ $table->name() }}" style="width: 16rem; max-width: 100%; background: #fff; border-radius: .5rem;">
    <a href="{{ $table->menuUrl() }}" target="_blank" rel="noopener noreferrer" style="overflow-wrap: anywhere; text-align: center; text-decoration: underline;">{{ $table->menuUrl() }}</a>
</div>
