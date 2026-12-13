@extends('layouts.admin')
@section('content')
<section class="admin-dashboard" aria-labelledby="dashboard-title">
    <header class="dashboard-heading">
        <h1 id="dashboard-title">Dashboard</h1>
        <p>Resumen de la actividad de Beervana.</p>
    </header>
    <div class="dashboard-metrics">
        <article class="metric-card"><i class="fas fa-beer" aria-hidden="true"></i><div><h2>Tipos de cervezas</h2><p>{{ $totalCervezas }}</p></div></article>
        <article class="metric-card"><i class="fas fa-boxes" aria-hidden="true"></i><div><h2>Stock disponible</h2><p>{{ $totalStock }} <small>u.</small></p></div></article>
        <article class="metric-card" title="Pedidos con reserva de stock activa"><i class="fas fa-clipboard-list" aria-hidden="true"></i><div><h2>Pendientes de pago</h2><p>{{ $pedidosPendientes }}</p></div></article>
        <article class="metric-card metric-card--critical" title="Cervezas con {{ $umbralStockBajo }} unidades o menos"><i class="fas fa-exclamation-triangle" aria-hidden="true"></i><div><h2>Stock crítico</h2><p>{{ $totalStockCritico }} <small>ítems</small></p></div></article>
    </div>
    <div class="dashboard-grid">
        <section class="dashboard-panel dashboard-wide" id="alertas-stock" aria-labelledby="dashboard-alert-title">
            <h2 id="dashboard-alert-title">Alertas del sistema</h2>
            <ul class="dashboard-alerts">
                @forelse ($alertas as $alerta)
                    @php($sinStock = $alerta->stock <= 0)
                    <li class="dashboard-alert--{{ $sinStock ? 'danger' : 'warning' }}">
                        <a class="dashboard-alert-link" href="{{ route('cervezas.edit', $alerta) }}#stock">
                            <i class="fas fa-exclamation-triangle" aria-hidden="true"></i>
                            <span class="dashboard-alert-product">
                                <small>{{ $sinStock ? 'Sin stock' : 'Stock bajo' }}</small>
                                <strong>{{ $alerta->nombre }}</strong>
                            </span>
                            <span class="dashboard-alert-stock">{{ $alerta->stock }} {{ $alerta->stock == 1 ? 'unidad' : 'unidades' }}</span>
                            <span class="dashboard-alert-action">
                                Actualizar stock <i class="fas fa-chevron-right" aria-hidden="true"></i>
                            </span>
                        </a>
                    </li>
                @empty
                    <li class="dashboard-empty">No hay alertas de stock.</li>
                @endforelse
            </ul>
        </section>
        @include('admin.partials.ventas-dashboard')
        <section class="dashboard-panel"><h2>Facturación por cerveza</h2><div class="dashboard-chart"><canvas id="facturacionChart" role="img" aria-label="Facturación por cerveza"></canvas></div></section>
        <div class="dashboard-rankings">
            <section class="dashboard-panel"><h2>Cervezas más vendidas</h2><ol class="dashboard-ranking">
                @forelse ($topCervezas as $cerveza)
                    <li><span>{{ $cerveza->nombre }}</span><strong>{{ $cerveza->total_vendido }} <small>ventas</small></strong></li>
                @empty
                    <li class="dashboard-empty">No hay ventas registradas aún.</li>
                @endforelse
            </ol></section>
            <section class="dashboard-panel" aria-labelledby="dashboard-least-sold-title">
                <h2 id="dashboard-least-sold-title">Cervezas menos vendidas</h2>
                <p class="sales-note">Ventas pagadas de cervezas con stock actual.</p>
                @foreach ($ventas as $periodo => $venta)
                    <div data-least-sold-period="{{ $periodo }}" @if ($periodo !== 'anio') hidden @endif>
                        <p class="sales-note">{{ $venta['titulo'] }} · {{ $venta['rango'] }}</p>
                        @if ($venta['menos_vendidas']->isEmpty())
                            <p class="dashboard-empty">No hay cervezas con stock actual.</p>
                        @else
                            <table class="dashboard-least-sold" aria-labelledby="dashboard-least-sold-title">
                                <thead>
                                    <tr>
                                        <th scope="col">Cerveza</th>
                                        <th scope="col">Unidades vendidas</th>
                                        <th scope="col">Stock actual</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($venta['menos_vendidas'] as $cerveza)
                                        <tr>
                                            <th scope="row">{{ $cerveza->nombre }}</th>
                                            <td>{{ $cerveza->total_vendido }}</td>
                                            <td>{{ $cerveza->stock }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @endif
                    </div>
                @endforeach
            </section>
        </div>
        <section class="dashboard-panel dashboard-wide" aria-labelledby="stock-por-marca">
            <h2 id="stock-por-marca">Stock por marca</h2>
            <div class="dashboard-stock-scroll" tabindex="0" role="region" aria-label="Gráfico de stock por marca">
                <div class="dashboard-chart" style="min-width: {{ $stockPorMarca->count() * 85 }}px">
                    <canvas id="stockChart" role="img" aria-label="Stock por marca"></canvas>
                </div>
            </div>
        </section>
    </div>
</section>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    Chart.defaults.color = '#675547';
    Chart.defaults.font.family = 'Arial, sans-serif';
    Chart.defaults.borderColor = '#D9C8B2';
    const ctx = document.getElementById('stockChart').getContext('2d');

    const stockChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: {{ Illuminate\Support\Js::from($stockPorMarca->keys()->all()) }},
            datasets: [{
                label: 'Stock total',
                data: {{ Illuminate\Support\Js::from($stockPorMarca->values()->all()) }},
                backgroundColor: '#342820',
                borderColor: '#35271F',
                borderWidth: 1,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                x: { ticks: { autoSkip: false } },
                y: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 10
                    }
                }
            }
        }
    });

    const ctxFacturacion = document.getElementById('facturacionChart').getContext('2d');
    //Facturacion por cerveza
    const facturacionChart = new Chart(ctxFacturacion, {
        type: 'bar',
        data: {
            labels: {!! json_encode($facturacionPorCerveza->pluck('cerveza')) !!},
            datasets: [{
                label: 'Total Facturado ($)',
                data: {!! json_encode($facturacionPorCerveza->pluck('total_facturado')) !!},
                backgroundColor: '#F0AD32',
                borderColor: '#E3A027',
                borderWidth: 1,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                x: {
                    beginAtZero: true
                }
            }
        }
    });

    const fechasVentas = document.querySelector('.sales-dates');
    fechasVentas.elements.desde.addEventListener('input', event => {
        fechasVentas.elements.hasta.min = event.target.value || '2000-01-01';
    });
    const ventasData = @json($ventas);
    const monedaVentas = new Intl.NumberFormat('es-AR', { style: 'currency', currency: 'ARS' });
    const ventasCanvas = document.getElementById('ventasChart');
    const ventasChart = new Chart(ventasCanvas.getContext('2d'), {
        type: 'line',
        data: { labels: [], datasets: [{
            label: 'Ingresos', data: [], borderColor: '#8A5427',
            backgroundColor: 'rgba(240, 173, 50, 0.15)', fill: true,
            tension: 0, borderWidth: 2, pointRadius: 2, pointHoverRadius: 5,
        }] },
        options: {
            responsive: true, maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: { legend: { display: false }, tooltip: { callbacks: {
                label: context => monedaVentas.format(context.parsed.y),
            } } },
            scales: {
                x: { grid: { display: false }, ticks: { maxTicksLimit: 12 }, title: { display: false, text: 'Mes' } },
                y: { beginAtZero: true, ticks: { callback: value => '$ ' + (value >= 1000000 ? (value / 1000000).toLocaleString('es-AR', {maximumFractionDigits: 3}) + ' M' : value.toLocaleString('es-AR')) } },
            },
        },
    });
    function mostrarVentas(periodo) {
        const datos = ventasData[periodo];
        document.querySelector('.sales-section .sales-summary').hidden = periodo !== 'rango';
        ventasChart.data.labels = datos.labels;
        ventasChart.data.datasets[0].data = datos.valores;
        ventasChart.options.scales.x.title.text = periodo === 'anio' ? 'Mes' : 'Día';
        ventasChart.update();
        ventasCanvas.setAttribute('aria-label', `Ingresos ${datos.titulo.toLowerCase()}: ${monedaVentas.format(datos.total)}, ${datos.cantidad} ventas cobradas`);
        document.getElementById('sales-range').textContent = datos.rango + ' · Hora argentina';
        document.getElementById('sales-total').textContent = monedaVentas.format(datos.total);
        document.getElementById('sales-count').textContent = datos.cantidad;
        document.getElementById('sales-average').textContent = monedaVentas.format(datos.ticket_promedio);
        document.getElementById('sales-empty').hidden = datos.cantidad > 0;
        document.querySelectorAll('[data-least-sold-period]').forEach(panel => {
            panel.hidden = panel.dataset.leastSoldPeriod !== periodo;
        });
        document.querySelectorAll('[data-sales-period]').forEach(button => {
            button.setAttribute('aria-pressed', String(button.dataset.salesPeriod === periodo));
        });
    }
    document.querySelectorAll('[data-sales-period]').forEach(button => {
        button.addEventListener('click', () => mostrarVentas(button.dataset.salesPeriod));
    });
    mostrarVentas(ventasData.rango ? 'rango' : 'anio');
</script>


@endsection
