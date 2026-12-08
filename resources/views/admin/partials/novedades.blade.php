<div class="admin-novedades"
     data-url="{{ route('admin.novedades.index') }}"
     data-csrf="{{ csrf_token() }}"
     data-toast="{{ request()->routeIs('admin.dashboard') && session('mostrar_novedades_admin') ? '1' : '0' }}">
    <button class="btn admin-novedades-campana" type="button" aria-label="Notificaciones"
            aria-controls="panel-novedades" aria-expanded="false">
        <i class="far fa-bell" aria-hidden="true"></i>
        <span class="admin-novedades-contador" aria-hidden="true" hidden></span>
    </button>

    <section class="admin-novedades-panel" id="panel-novedades" aria-labelledby="titulo-novedades" hidden>
        <h2 id="titulo-novedades">Notificaciones</h2>
        @include('admin.partials.lista-novedades')
    </section>

    <section class="admin-novedades-toast" aria-labelledby="titulo-aviso-novedades" hidden>
        <button class="btn admin-novedades-cerrar" type="button" aria-label="Cerrar aviso">
            <i class="fas fa-times" aria-hidden="true"></i>
        </button>
        <h2 id="titulo-aviso-novedades">Tenés novedades para revisar</h2>
        <p class="admin-novedades-resumen"></p>
        <button class="btn btn-solid admin-novedades-revisar" type="button">Revisar novedades</button>
        <span class="admin-novedades-tiempo" aria-hidden="true"></span>
    </section>
    <span class="visually-hidden admin-novedades-anuncio" role="status"></span>
</div>
