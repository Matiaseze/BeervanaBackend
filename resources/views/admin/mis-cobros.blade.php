@extends('layouts.admin')

@section('title', 'Mis cobros')

@section('content')
<link rel="stylesheet" href="{{ asset('assets/css/admin-caja.css') }}">
<div class="cash-page">
    <header class="cash-page-heading">
        <h1 class="titulo-panel">Mis cobros</h1>
        <p>{{ $esAdmin ? 'Ventas registradas en el mostrador.' : 'Ventas que registraste en el mostrador.' }}</p>
    </header>

    <dl class="cash-summary">
        <div class="cash-panel cash-metric">
            <dt>Total cobrado</dt>
            <dd class="cash-amount">${{ number_format($total, 2, ',', '.') }}</dd>
        </div>
        <div class="cash-panel cash-metric">
            <dt>Cobros registrados</dt>
            <dd class="cash-amount">{{ $facturas->count() }}</dd>
        </div>
    </dl>

    <form method="GET" action="{{ route('mis-cobros.index') }}" class="cash-panel cash-filter">
        <div>
            <label for="desde" class="form-label">Desde</label>
            <input type="date" name="desde" id="desde" class="form-control"
                   value="{{ $desde->format('Y-m-d') }}">
        </div>
        <div>
            <label for="hasta" class="form-label">Hasta</label>
            <input type="date" name="hasta" id="hasta" class="form-control"
                   value="{{ $hasta->format('Y-m-d') }}">
        </div>

        {{-- El admin puede mirar la caja de cualquiera; el empleado solo la suya --}}
        @if ($esAdmin)
            <div>
                <label for="cobrador" class="form-label">Cobrado por</label>
                <select name="cobrador" id="cobrador" class="form-select">
                    @foreach ($personal as $persona)
                        <option value="{{ $persona->id }}" @selected($persona->id === $cobradorId)>
                            {{ $persona->name }} ({{ $persona->rol }})
                        </option>
                    @endforeach
                </select>
            </div>
        @endif

        <div>
            <button class="btn cash-primary w-100" type="submit">Filtrar</button>
        </div>
    </form>

    <section class="cash-panel" aria-labelledby="historial-cobros">
        <h2 id="historial-cobros">Historial de cobros</h2>

        @if ($facturas->isEmpty())
            <p class="cash-empty">No registraste cobros en este período.</p>
        @else
            <div class="table-responsive">
                <table role="table" class="mobile-records table cash-table align-middle">
                    <thead class="table-light">
                        <tr role="row">
                            <th scope="col" role="columnheader">Factura</th>
                            <th scope="col" role="columnheader">Pedido</th>
                            <th scope="col" role="columnheader">Cliente</th>
                            <th scope="col" role="columnheader">Productos</th>
                            <th scope="col" role="columnheader">Fecha y hora</th>
                            <th scope="col" role="columnheader" class="text-end">Importe</th>
                        </tr>
                    </thead>
                    <tbody role="rowgroup">
                        @foreach ($facturas as $factura)
                            <tr role="row">
                                <td data-label="Factura" role="cell">N.º {{ str_pad($factura->id, 8, '0', STR_PAD_LEFT) }}</td>
                                <td data-label="Pedido" role="cell">{{ $factura->pedido?->codigo }}</td>
                                <td data-label="Cliente" role="cell">{{ $factura->user->name }}</td>
                                <td data-label="Productos" role="cell">
                                    <small>
                                        @foreach ($factura->pedido?->items ?? [] as $item)
                                            {{ $item->cantidad }}× {{ $item->cerveza->nombre }}@if (! $loop->last)<br>@endif
                                        @endforeach
                                    </small>
                                </td>
                                <td data-label="Fecha y hora" role="cell"><small>{{ $factura->created_at->format('d/m/Y H:i') }}</small></td>
                                <td data-label="Importe" role="cell" class="text-end fw-bold">${{ number_format($factura->precio_total, 2, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="table-light">
                        <tr role="row">
                            <th scope="row" role="rowheader" colspan="5" class="text-end">Total</th>
                            <td role="cell" class="text-end">${{ number_format($total, 2, ',', '.') }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </section>
</div>
@endsection
