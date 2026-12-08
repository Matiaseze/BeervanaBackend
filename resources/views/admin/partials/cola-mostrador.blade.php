    <section class="cash-panel" aria-labelledby="pedidos-confirmados">
        <div class="cash-section-heading">
            <h2 id="pedidos-confirmados">Pedidos confirmados</h2>
            <span class="cash-badge">{{ $confirmados->count() }}</span>
        </div>
        <p class="cash-section-note">El cliente confirmó que viene a pagar al local.</p>
        @include('admin.partials.tabla-pedidos', ['pedidos' => $confirmados, 'vacio' => 'No hay otros pedidos confirmados para mostrar.'])
    </section>
