@php
    $seccionPanel = match (true) {
        request()->routeIs('home') => 'Home',
        request()->routeIs('admin.dashboard') => 'Dashboard',
        request()->routeIs('mostrador.*') => 'Mostrador',
        request()->routeIs('mis-cobros.*') => 'Mis cobros',
        request()->routeIs('cervezas.*') => 'Cervezas',
        request()->routeIs('marcas.*') => 'Marcas',
        request()->routeIs('tipo-fermentaciones.*') => 'Fermentaciones',
        request()->routeIs('estilos.*') => 'Estilos',
        request()->routeIs('usuarios.*') => 'Usuarios',
        request()->routeIs('perfil.*') => 'Mi perfil',
        default => 'Panel',
    };
@endphp
<header class="admin-topbar">
    <button class="btn admin-menu-button d-lg-none" type="button" data-bs-toggle="offcanvas"
        data-bs-target="#mobileSidebar" aria-controls="mobileSidebar" aria-label="Abrir menú">
        <i class="fas fa-bars" aria-hidden="true"></i>
    </button>
    <div class="admin-breadcrumb"><span class="d-none d-sm-inline">Administración <span aria-hidden="true">/</span> </span>{{ $seccionPanel }}</div>
    @if(auth()->user()?->esAdmin())
        @include('admin.partials.novedades')
    @endif
</header>
