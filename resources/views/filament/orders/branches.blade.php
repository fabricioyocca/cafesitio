<x-filament-panels::layout.base>
    <main class="branch-chooser">
        <img class="branch-chooser__logo" src="{{ asset('assets/images/manina/web/logo-ink.webp') }}" alt="MANINA" width="525" height="135">
        <img class="branch-chooser__logo branch-chooser__logo--dark" src="{{ asset('assets/images/manina/web/logo-paper.webp') }}" alt="" width="525" height="135">

        @if ($branches->isEmpty())
            <h1 class="branch-chooser__title">Hoy no tenés una sucursal asignada</h1>
            <p class="branch-chooser__text">
                @if ($user->is_admin)
                    Todavía no hay sucursales. Agregá la primera desde <a href="{{ url('/admin/sucursales') }}">Administración</a>.
                @else
                    Hablá con el encargado de la sucursal donde te toca trabajar para que te agregue.
                @endif
            </p>
        @else
            <h1 class="branch-chooser__title">¿En qué sucursal estás?</h1>
            <ul class="branch-chooser__list">
                @foreach ($branches as $branch)
                    <li>
                        <a class="branch-chooser__branch" href="{{ filament()->getUrl($branch) }}">
                            <strong>{{ $branch->name }}</strong>
                            <span>{{ $branch->fullAddress() ?: 'Sin dirección cargada' }}@unless ($user->is_admin) · {{ $user->roleAt($branch->id)->getLabel() }}@endunless</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif

        <form method="POST" action="{{ filament()->getLogoutUrl() }}">
            @csrf
            <button class="branch-chooser__logout" type="submit">Salir ({{ $user->name }})</button>
        </form>
    </main>
</x-filament-panels::layout.base>
