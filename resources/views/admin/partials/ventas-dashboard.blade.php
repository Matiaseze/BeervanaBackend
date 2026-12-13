<section class="sales-section" aria-labelledby="sales-title">
    <div class="dashboard-panel mb-3">
        <div class="sales-heading">
            <div>
                <h2 id="sales-title">Ingresos por ventas</h2>
                <p class="sales-note">Cobros en ARS · Incluye envío · Hora argentina</p>
            </div>
            <form method="get" action="{{ route('admin.dashboard') }}#sales-title" class="sales-dates">
                <label>Desde
                    <input type="date" name="desde" min="2000-01-01" max="{{ $hoy }}" required value="{{ $desde }}">
                </label>
                <label>Hasta
                    <input type="date" name="hasta" min="{{ $desde }}" max="{{ $hoy }}" required value="{{ $hasta }}">
                </label>
                <button type="submit">Aplicar</button>
            </form>
            @error('hasta') <p class="text-danger" role="alert">{{ $message }}</p> @enderror
            @error('desde') <p class="text-danger" role="alert">{{ $message }}</p> @enderror
        </div>
        <div class="sales-metrics mb-0">
            @foreach ($ventas as $periodo => $venta)
                @continue($periodo === 'rango')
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
                    <small title="Comparación hasta el mismo punto del período anterior">{{ $venta['comparacion'] }} · $ {{ number_format($venta['anterior'], 2, ',', '.') }}</small>
                </article>
            @endforeach
        </div>
    </div>
    <section class="dashboard-panel sales-panel" aria-labelledby="sales-chart-title">
        <div class="sales-chart-header">
            <h3 id="sales-chart-title">Evolución de ingresos</h3>
            <div class="sales-tabs" role="group" aria-label="Período del gráfico">
                @isset($ventas['rango'])
                    <button type="button" data-sales-period="rango" aria-pressed="false">Rango</button>
                @endisset
                <button type="button" data-sales-period="semana"  aria-pressed="false">Semana</button>
                <button type="button" data-sales-period="mes" aria-pressed="false">Mes</button>
                <button type="button" data-sales-period="anio" aria-pressed="true">Año</button>
            </div>
        </div>
        <p class="sales-note" id="sales-range"></p>
        <div class="sales-chart"><canvas id="ventasChart" role="img" aria-label="Facturación mensual"></canvas></div>
        <p id="sales-empty" class="sales-note" hidden>No hay cobros registrados en este período.</p>
        <div class="sales-summary" aria-live="polite" aria-atomic="true">
            <span>Total cobrado <strong id="sales-total"></strong></span>
            <span>Ventas cobradas <strong id="sales-count"></strong></span>
            <span>Ticket promedio <strong id="sales-average"></strong></span>
        </div>
        <p class="visually-hidden">Importes por intervalo, no acumulados. El último intervalo llega hasta la fecha de corte.</p>
    </section>
</section>
