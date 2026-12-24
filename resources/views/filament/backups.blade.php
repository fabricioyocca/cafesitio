<x-filament-panels::page>
    <x-filament::section>
        <x-slot name="heading">Copias guardadas</x-slot>
        <x-slot name="description">Cada una tiene la base de datos y las imágenes. Incluye teléfonos de clientes: guardala en un lugar seguro. {{ $copyPath ? "También se duplican en {$copyPath}." : 'Están en esta misma computadora, así que descargá una cada tanto a otro lugar.' }}</x-slot>

        @forelse ($backups as $backup)
            <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem; padding: .75rem 0;">
                <span>{{ $backup['created_at']->format('d/m/Y H:i') }} · {{ Number::fileSize($backup['size'], precision: 1) }}</span>
                <x-filament::button tag="a" color="gray" size="sm" :href="route('filament.admin.backups.download', ['name' => $backup['name']])">Descargar</x-filament::button>
            </div>
        @empty
            <p>Todavía no hay ninguna.</p>
        @endforelse
    </x-filament::section>
</x-filament-panels::page>
