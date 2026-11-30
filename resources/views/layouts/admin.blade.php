<!DOCTYPE html>
<html lang="es">
<head>
    @include('partials.admin-head')
    <link rel="stylesheet" href="{{ asset('assets/css/admin-panel.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/admin-responsive.css') }}">
    @if(auth()->user()?->esAdmin())
        <link rel="stylesheet" href="{{ asset('assets/css/admin-novedades.css') }}">
        <script src="{{ asset('assets/js/admin-novedades.js') }}" defer></script>
    @endif
    @if(auth()->user()?->esAdmin() || request()->routeIs('admin.dashboard', 'cervezas.destacadas.*'))
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&display=swap" rel="stylesheet">
    @endif
    @if(request()->routeIs('admin.dashboard'))
        <link rel="stylesheet" href="{{ asset('assets/css/dashboard-typography.css') }}">
    @endif
</head>
<body class="beervana-admin">
    <div class="admin-shell">
        @include('partials.sidebar')
        <div class="admin-main">
            @include('partials.nav')
            <main class="admin-content" id="contenido-principal">
                @yield('content')
            </main>
        </div>
    </div>
    @include('partials.confirmacion')
    @include('partials.admin-scripts')
    <script src="{{ asset('assets/js/admin-ui.js') }}"></script>
</body>
</html>
