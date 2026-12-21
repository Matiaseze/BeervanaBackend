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
        @foreach ($ventas as $periodo => $venta)
            <div class="dashboard-wide beer-pair" data-ranking="{{ $periodo }}" @if ($periodo !== 'anio') hidden @endif>
                @foreach (['mas_vendidas' => 'Cervezas más vendidas', 'menos_vendidas' => 'Cervezas menos vendidas'] as $clave => $titulo)
                    <section class="dashboard-panel">
                        <h2>{{ $titulo }}</h2>
                        <p class="sales-note">{{ $venta['rango'] }} · {{ $loop->first ? 'Incluye agotadas' : 'Solo con stock' }}</p>
                        <table class="beer-ranking" aria-label="{{ $titulo }}">
                            <thead><tr><th scope="col">Cerveza</th><th scope="col">Unidades</th><th scope="col">Stock</th></tr></thead>
                            <tbody>
                                @forelse ($venta[$clave] as $cerveza)
                                    <tr>
                                        <th scope="row">{{ $cerveza->nombre }}</th>
                                        <td>{{ $cerveza->total_vendido }}</td>
                                        <td>{{ $cerveza->stock }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3">{{ $clave === 'mas_vendidas' ? 'Sin ventas en este período.' : 'Sin cervezas en stock.' }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </section>
                @endforeach
            </div>
        @endforeach
        <section class="dashboard-panel">
            <h2>Facturación por cerveza</h2>
            <p class="sales-note">Las 10 de mayor facturación histórica · ARS</p>
            @if ($facturacionPorCerveza->isEmpty())
                <p class="dashboard-empty">Sin ventas registradas.</p>
            @else
                <div class="dashboard-chart"><canvas id="facturacionChart" role="img" aria-label="Facturación por cerveza"></canvas></div>
            @endif
        </section>
        <section class="dashboard-panel">
            <h2>Stock por marca</h2>
            <p class="sales-note">Unidades disponibles · Deslizá para ver más marcas</p>
            @if ($stockPorMarca->isEmpty())
                <p class="dashboard-empty">Sin marcas registradas.</p>
            @else
                <div class="dashboard-stock-scroll" tabindex="0" role="region" aria-label="Gráfico de stock por marca">
                    <div class="dashboard-chart" style="min-width: {{ $stockPorMarca->count() * 60 }}px">
                        <canvas id="stockChart" role="img" aria-label="Stock por marca"></canvas>
                    </div>
                </div>
            @endif
        </section>
        <section class="dashboard-panel dashboard-wide visits">
            <div>
                <h2>Tráfico web · últimos 7 días</h2>
                <p><strong>{{ number_format(array_sum($trafico), 0, ',', '.') }}</strong> vistas autorizadas</p>
                <div class="dashboard-chart"><canvas id="visitasChart" role="img" aria-label="Vistas diarias de la tienda">
                    @foreach ($traficoDiario as $dia => $vistas)
                        {{ $dia }} · {{ $vistas }} vistas
                    @endforeach
                </canvas></div>
            </div>
            <div class="visit-breakdown">
                <h2>Vistas por sección</h2>
                @foreach (['inicio'=>'Inicio','catalogo'=>'Catálogo','ficha'=>'Fichas de producto'] as $clave => $etiqueta)
                    <label>{{ $etiqueta }} <b>{{ number_format($trafico[$clave], 0, ',', '.') }}</b>
                        <progress value="{{ $trafico[$clave] }}" max="{{ max(1, array_sum($trafico)) }}"></progress>
                    </label>
                @endforeach
            </div>
            <p class="sales-note dashboard-wide"><i class="fas fa-circle-info" aria-hidden="true"></i> Incluye hoy. Solo se cuentan vistas con autorización. Una persona puede generar varias vistas.</p>
        </section>
    </div>
</section>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    Chart.defaults.color = '#675547';
    Chart.defaults.font.family = 'Arial, sans-serif';
    Chart.defaults.plugins.legend.display = false;
    Chart.defaults.maintainAspectRatio = false;
    const importes = {{ Js::from($facturacionPorCerveza) }};
    const marcas = {{ Js::from($stockPorMarca->keys()) }};
    const vistas = {{ Js::from($traficoDiario) }};
    function abreviar(texto, limite) {
        return texto.length > limite ? texto.slice(0, limite - 1) + '…' : texto;
    }
    if (importes.length) {
        new Chart(document.getElementById('facturacionChart'), {
            type: 'bar',
            data: { labels: importes.map(i => i.cerveza), datasets: [{
                data: importes.map(i => Number(i.total_facturado)), label: 'ARS',
                backgroundColor: '#efa729', borderRadius: 5, maxBarThickness: 16
            }] },
            options: { indexAxis: 'y', scales: {
                y: { grid: { display: false }, ticks: { autoSkip: false, callback(value) {
                    return abreviar(this.getLabelForValue(value), this.chart.width < 400 ? 13 : 23);
                } } },
                x: { ticks: { maxTicksLimit: 4, callback: v => '$' + v.toLocaleString('es-AR', {notation:'compact'}) } }
            } }
        });
    }
    if (marcas.length) {
        new Chart(document.getElementById('stockChart'), {
            type: 'bar',
            data: { labels: marcas, datasets: [{
                data: {{ Js::from($stockPorMarca->values()) }}, label: 'Stock',
                backgroundColor: '#87512c', borderRadius: 6, maxBarThickness: 36
            }] },
            options: { scales: {
                x: { grid: { display: false }, ticks: { autoSkip: false, maxRotation: 30,
                    callback(value) { return abreviar(this.getLabelForValue(value), 14); } } },
                y: { ticks: { precision: 0 } }
            } }
        });
    }
    new Chart(document.getElementById('visitasChart'), {
        type: 'line',
        data: { labels: Object.keys(vistas).map(d => d.slice(5).split('-').reverse().join('/')), datasets: [{
            label: 'Vistas', data: Object.values(vistas), borderColor: '#df9011', pointBackgroundColor: '#fff',
            pointRadius: 4, backgroundColor: 'rgba(240,173,50,.18)', fill: true, tension: .22
        }] },
        options: { scales: {
            x: { grid: { display: false } },
            y: { beginAtZero: true, suggestedMax: 1, ticks: { precision: 0, maxTicksLimit: 6 } }
        } }
    });

    // Alinear las filas por posición solo cuando las tablas comparten una fila.
    function igualarFilas() {
        const par = document.querySelector('[data-ranking]:not([hidden])');
        const [a, b] = par.children;
        const filas = [...a.querySelectorAll('h2, p, tr')];
        const otras = [...b.querySelectorAll('h2, p, tr')];
        [...filas, ...otras].forEach(el => el.style.height = '');
        if (a.offsetTop !== b.offsetTop) return;
        const altos = filas.map((el, i) => Math.max(el.offsetHeight, otras[i]?.offsetHeight || 0));
        altos.forEach((alto, i) => {
            if (otras[i]) filas[i].style.height = otras[i].style.height = alto + 'px';
        });
    }
    let anchoAnterior;
    new ResizeObserver(([entrada]) => {
        if (entrada.contentRect.width !== anchoAnterior) {
            anchoAnterior = entrada.contentRect.width;
            igualarFilas();
        }
    }).observe(document.querySelector('.dashboard-grid'));
    document.fonts.ready.then(igualarFilas);

    const fechasVentas = document.querySelector('.sales-dates');
    fechasVentas.elements.desde.addEventListener('input', event => {
        fechasVentas.elements.hasta.min = event.target.value || '2000-01-01';
    });
    const ventasData = {{ Js::from(collect($ventas)->map(fn ($v) => \Illuminate\Support\Arr::except($v, ['mas_vendidas', 'menos_vendidas']))) }};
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
        document.querySelectorAll('[data-ranking]').forEach(panel => {
            panel.hidden = panel.dataset.ranking !== periodo;
        });
        igualarFilas();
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
