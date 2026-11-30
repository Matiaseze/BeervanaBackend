<section class="sales-section" aria-labelledby="sales-title">
    <div class="dashboard-panel mb-3">
        <h2 id="sales-title" class="mb-2">Ingresos por ventas</h2>
        <p class="sales-note">Cobros registrados en ARS · Incluye envío · Hora argentina</p>
        <div class="sales-metrics mb-0">
            @foreach ($ventas as $periodo => $venta)
                <article class="sales-card">
                    <h3>{{ $venta['titulo'] }}</h3>
                    <p class="sales-amount">$ {{ number_format($venta['total'], 2, ',', '.') }}</p>
                    <p class="sales-change sales-change--{{ $venta['tendencia'] }}">
                        {{ $venta['diferencia'] > 0 ? '+' : ($venta['diferencia'] < 0 ? '−' : '') }}$ {{ number_format(abs($venta['diferencia']), 2, ',', '.') }}
                        @if ($venta['porcentaje'] !== null)
                            ({{ $venta['porcentaje'] > 0 ? '+' : '' }}{{ number_format($venta['porcentaje'], 1, ',', '.') }} %)
                        @else
                            <span>· Sin base de comparación</span>
                        @endif
                    </p>
                    <small>{{ $venta['comparacion'] }}: $ {{ number_format($venta['anterior'], 2, ',', '.') }}</small>
                </article>
            @endforeach
        </div>
    </div>
    <section class="dashboard-panel sales-panel" aria-labelledby="sales-chart-title">
        <div class="sales-chart-header">
            <h3 id="sales-chart-title">Evolución de ingresos</h3>
            <div class="sales-tabs" role="group" aria-label="Período del gráfico">
                <button type="button" data-sales-period="dia" aria-pressed="true">Hoy</button>
                <button type="button" data-sales-period="semana" aria-pressed="false">Semana</button>
                <button type="button" data-sales-period="mes" aria-pressed="false">Mes</button>
            </div>
        </div>
        <p class="sales-note" id="sales-range"></p>
        <div class="sales-chart"><canvas id="ventasChart" role="img" aria-label="Ingresos por hora de hoy"></canvas></div>
        <p id="sales-empty" class="sales-note" hidden>No hay cobros registrados en este período.</p>
        <div class="sales-summary" aria-live="polite" aria-atomic="true">
            <span>Total cobrado <strong id="sales-total"></strong></span>
            <span>Ventas cobradas <strong id="sales-count"></strong></span>
            <span>Ticket promedio <strong id="sales-average"></strong></span>
        </div>
        <p class="sales-note sales-chart-help">Importes por intervalo, no acumulados. El último intervalo está en curso. Sin cobros, el valor es cero.</p>
    </section>
</section>
