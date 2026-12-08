@extends('layouts.admin')

@section('title', 'Mostrador')

@php
    // Un pedido con poco tiempo se atiende primero: se marca en rojo para que
    // salte a la vista sin tener que leer todas las fechas.
    $urgencia = fn ($minutos) => $minutos < 120 ? 'text-danger fw-bold' : 'text-muted';

    $restante = function ($minutos) {
        if ($minutos <= 0) return 'vencido';
        $horas = intdiv($minutos, 60);
        $mins = $minutos % 60;
        if ($horas >= 24) return intdiv($horas, 24) . 'd ' . ($horas % 24) . 'h';
        return $horas > 0 ? "{$horas}h {$mins}m" : "{$mins}m";
    };
@endphp

@section('content')
<link rel="stylesheet" href="{{ asset('assets/css/admin-caja.css') }}">
<div class="cash-page">
    <header class="cash-page-heading">
        <h1 class="titulo-panel">Mostrador</h1>
    </header>

    @if (session('exito'))
        <div class="alert alert-success">{{ session('exito') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    {{-- ── Buscar por el código que trae el cliente ───────────────────────── --}}
    <div class="cash-panel">
        <form method="GET" action="{{ route('mostrador.index') }}" class="cash-search">
            <label for="codigo" class="form-label">Código del comprobante</label>
            <input type="text" name="codigo" id="codigo" value="{{ $buscado }}"
                   class="form-control text-uppercase"
                   placeholder="BV-XXXXXX" autofocus autocomplete="off">
            <button class="btn cash-primary" type="submit">Buscar</button>
        </form>

        @if ($sinResultado)
            <div class="alert alert-warning mt-3 mb-0">
                No hay ningún pedido con el código <strong>{{ strtoupper($buscado) }}</strong>.
            </div>
        @endif
    </div>

    {{-- ── El pedido encontrado ───────────────────────────────────────────── --}}
    @if ($encontrado)
        @php $vigente = $encontrado->estaVigente(); @endphp
        <div class="cash-order">
            <section class="cash-panel" aria-labelledby="pedido-encontrado">
                <div class="cash-section-heading">
                    <h2 id="pedido-encontrado">Pedido {{ $encontrado->codigo }}</h2>
                    <span class="cash-badge">{{ ucfirst($encontrado->estado) }}</span>
                </div>
                {{-- Verificar la identidad antes de cobrar: el código dice QUÉ
                     pedido es, no QUIÉN lo trae. --}}
                <div class="cash-identity">
                    <strong>A nombre de:</strong> {{ $encontrado->user->name }}
                    ({{ $encontrado->user->email }})<br>
                    <small>Pedí un documento y verificá que coincida antes de entregar.</small>
                </div>

                <p class="mb-1">
                    <strong>Entrega:</strong>
                    {{ $encontrado->metodo_entrega === 'retiro' ? 'Retiro en el local' : 'Envío a domicilio' }}
                </p>
                @if ($vigente)
                    <p class="{{ $urgencia($encontrado->minutosRestantes()) }}">
                        Reserva vigente · quedan {{ $restante($encontrado->minutosRestantes()) }}
                    </p>
                @endif

                <table role="table" class="mobile-records table cash-table cash-items">
                    <thead role="rowgroup">
                        <tr role="row"><th scope="col" role="columnheader">Producto</th><th scope="col" role="columnheader" class="text-center">Cant.</th><th scope="col" role="columnheader" class="text-center">P. unit.</th><th scope="col" role="columnheader" class="text-end">Subtotal</th></tr>
                    </thead>
                    <tbody role="rowgroup">
                        @foreach ($encontrado->items as $item)
                            <tr role="row">
                                <td data-label="Producto" role="cell">{{ $item->cerveza->nombre }}</td>
                                <td data-label="Cantidad" role="cell" class="text-center">{{ $item->cantidad }}</td>
                                <td data-label="Precio unitario" role="cell" class="text-center">${{ number_format($item->precio_unitario, 2, ',', '.') }}</td>
                                <td data-label="Subtotal" role="cell" class="text-end">${{ number_format($item->subtotal, 2, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

            </section>

            <section class="cash-panel cash-payment" aria-labelledby="cobrar-pedido">
                <h2 id="cobrar-pedido">Cobrar pedido</h2>
                <div class="cash-payment-total">
                    <span>{{ $encontrado->estado === \App\Models\Pedido::PAGADO || ! $vigente ? 'Total del pedido' : 'Total a cobrar' }}</span>
                    <strong class="cash-amount">${{ number_format($encontrado->precio_total, 2, ',', '.') }}</strong>
                    @if ($vigente && $encontrado->estado !== \App\Models\Pedido::PAGADO)
                        <small>Cobrá este importe, no el impreso en el comprobante.</small>
                    @endif
                </div>

                @if ($encontrado->estado === \App\Models\Pedido::PAGADO)
                    <div class="alert alert-secondary mt-3 mb-0">
                        Ya fue cobrado. Factura N.º {{ $encontrado->factura?->id }}
                        @if ($encontrado->factura?->medio_pago === 'mercadopago')
                            <span class="badge bg-info text-dark ms-1">Pagado con Mercado Pago</span>
                        @endif
                        <div class="small mt-1">No cobres nada: entregá el pedido.</div>
                    </div>
                @elseif (! $vigente)
                    <div class="alert alert-danger mt-3 mb-0">
                        Este pedido no se puede cobrar (estado: {{ $encontrado->estado }}).
                    </div>
                @else
                    <div class="d-grid gap-2 mt-3">
                        <form method="POST" action="{{ route('mostrador.cobrar', $encontrado->id) }}"
                            data-confirm-title="Confirmar cobro en efectivo"
                            data-confirm-message="Vas a registrar un cobro de ${{ number_format($encontrado->precio_total, 2, ',', '.') }} a nombre de {{ $encontrado->user->name }}. Confirmá que recibiste el dinero antes de emitir la factura."
                            data-confirm-button="Registrar cobro">
                            @csrf
                            <button type="submit" class="btn cash-primary w-100">
                                Cobrar en efectivo
                            </button>
                        </form>

                        {{-- El cliente paga con el celular ahí mismo: se genera el
                             cobro y la pantalla siguiente muestra el QR y espera la
                             confirmación de MP. La factura sale sola cuando acredita. --}}
                        <form method="POST" action="{{ route('mostrador.mp.crear', $encontrado->id) }}">
                            @csrf
                            <button type="submit" class="btn cash-secondary w-100">
                                Cobrar con Mercado Pago
                            </button>
                        </form>
                    </div>
                @endif
            </section>
        </div>
    @endif

    <div id="mostrador-cola" class="d-grid gap-3" data-url="{{ route('mostrador.index', ['codigo' => $buscado, 'cola' => 1]) }}">
        @include('admin.partials.cola-mostrador')
    </div>
</div>
<script>
    (() => {
        const cola = document.getElementById('mostrador-cola');
        let consultando = false;
        let ultimaRespuesta;

        async function actualizarCola() {
            if (consultando || document.hidden || cola.contains(document.activeElement)) return;
            consultando = true;

            try {
                const respuesta = await fetch(cola.dataset.url, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    cache: 'no-store',
                    redirect: 'error',
                });
                if (!respuesta.ok) return;

                const contenido = await respuesta.text();
                if (contenido !== ultimaRespuesta && !cola.contains(document.activeElement)) {
                    cola.innerHTML = contenido;
                    ultimaRespuesta = contenido;
                }
            } catch {
                // La cola anterior sigue disponible hasta la próxima consulta.
            } finally {
                consultando = false;
            }
        }

        window.setInterval(actualizarCola, 5000);
        document.addEventListener('visibilitychange', actualizarCola);
    })();
</script>
@endsection
