@php
    $enlacesPanel = [
        ['mostrador.index', 'mostrador.*', 'fa-cash-register', 'Mostrador'],
        ['mis-cobros.index', 'mis-cobros.*', 'fa-receipt', 'Mis cobros'],
    ];
    $enlacesAdmin = [
        ['admin.dashboard', 'admin.dashboard', 'fa-home', 'Dashboard'],
        ['promociones.index', 'promociones.*', 'fa-tags', 'Promociones'],
        ['cervezas.index', 'cervezas.*', 'fa-beer', 'Cervezas'],
        ['marcas.index', 'marcas.*', 'fa-industry', 'Marcas'],
        ['tipo-fermentaciones.index', 'tipo-fermentaciones.*', 'fa-flask', 'Fermentaciones'],
        ['estilos.index', 'estilos.*', 'fa-tags', 'Estilos'],
        ['usuarios.index', 'usuarios.*', 'fa-users', 'Usuarios'],
        ['admin.envio.edit', 'admin.envio.*', 'fa-truck', 'Envío'],
    ];
@endphp
<nav class="admin-menu" aria-label="Secciones del panel">
    @foreach ($enlacesPanel as [$ruta, $patron, $icono, $texto])
        <a href="{{ route($ruta) }}" class="nav-link {{ request()->routeIs($patron) ? 'active' : '' }}"
            @if(request()->routeIs($patron)) aria-current="page" @endif>
            <i class="fas {{ $icono }}" aria-hidden="true"></i><span>{{ $texto }}</span>
        </a>
    @endforeach
    @if ($yo?->esAdmin())
        <hr>
        @foreach ($enlacesAdmin as [$ruta, $patron, $icono, $texto])
            <a href="{{ route($ruta) }}" class="nav-link {{ request()->routeIs($patron) ? 'active' : '' }}"
                @if(request()->routeIs($patron)) aria-current="page" @endif>
                <i class="fas {{ $icono }}" aria-hidden="true"></i><span>{{ $texto }}</span>
            </a>
        @endforeach
    @endif
</nav>
