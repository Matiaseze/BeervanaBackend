@php
    $yo = auth()->user();
    $etiquetaRolSidebar = ['empleado' => 'Empleado', 'admin' => 'Administrador'][$yo?->rol] ?? '';
@endphp
<aside id="sidebar" class="sidebar admin-sidebar d-none d-lg-flex flex-column" aria-label="Menú principal">
    <a class="admin-brand" href="{{ $yo?->paginaInicial() ?? route('login') }}">
        <img src="{{ asset('assets/beervana_side_logo.png') }}" alt="Beervana">
    </a>
    @include('partials.admin-menu')
    @include('partials.sidebar-cuenta', ['yo' => $yo, 'etiquetaRol' => $etiquetaRolSidebar])
</aside>
<div class="offcanvas offcanvas-start sidebar admin-sidebar" tabindex="-1" id="mobileSidebar" aria-labelledby="mobileSidebarLabel">
    <div class="offcanvas-header">
        <a class="admin-brand" href="{{ $yo?->paginaInicial() ?? route('login') }}">
            <img src="{{ asset('assets/beervana_side_logo.png') }}" alt="Beervana" id="mobileSidebarLabel">
        </a>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Cerrar menú"></button>
    </div>
    <div class="offcanvas-body d-flex flex-column">
        @include('partials.admin-menu')
        @include('partials.sidebar-cuenta', ['yo' => $yo, 'etiquetaRol' => $etiquetaRolSidebar])
    </div>
</div>
