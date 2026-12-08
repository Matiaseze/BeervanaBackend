{{-- Tabla de pedidos activos para el mostrador.
     Espera: $pedidos (colección) y $vacio (texto cuando no hay ninguno). --}}
@php
    $urgencia = fn ($minutos) => $minutos < 120 ? 'text-danger fw-bold' : 'text-muted';
    $restante = function ($minutos) {
        if ($minutos <= 0) return 'vencido';
        $horas = intdiv($minutos, 60);
        $mins = $minutos % 60;
        if ($horas >= 24) return intdiv($horas, 24) . 'd ' . ($horas % 24) . 'h';
        return $horas > 0 ? "{$horas}h {$mins}m" : "{$mins}m";
    };
@endphp

@if ($pedidos->isEmpty())
    <p class="cash-empty">{{ $vacio }}</p>
@else
    <div class="table-responsive">
        <table role="table" class="mobile-records table cash-table align-middle">
            <thead class="table-light">
                <tr role="row">
                    <th scope="col" role="columnheader">Código</th>
                    <th scope="col" role="columnheader">Cliente</th>
                    <th scope="col" role="columnheader">Productos</th>
                    <th scope="col" role="columnheader">Entrega</th>
                    <th scope="col" role="columnheader" class="text-center">Total</th>
                    <th scope="col" role="columnheader">Tiempo restante</th>
                    <th scope="col" role="columnheader"><span class="visually-hidden">Acciones</span></th>
                </tr>
            </thead>
            <tbody role="rowgroup">
                @foreach ($pedidos as $pedido)
                    <tr role="row">
                        <td data-label="Código" role="cell" class="fw-bold">{{ $pedido->codigo }}</td>
                        <td data-label="Cliente" role="cell">{{ $pedido->user->name }}</td>
                        <td data-label="Productos" role="cell">
                            <small>
                                @foreach ($pedido->items as $item)
                                    {{ $item->cantidad }}× {{ $item->cerveza->nombre }}@if (! $loop->last)<br>@endif
                                @endforeach
                            </small>
                        </td>
                        <td data-label="Entrega" role="cell">
                            <small>{{ $pedido->metodo_entrega === 'retiro' ? 'Retiro' : 'Envío' }}</small>
                        </td>
                        <td data-label="Total" role="cell" class="text-end">${{ number_format($pedido->precio_total, 2, ',', '.') }}</td>
                        <td data-label="Tiempo restante" role="cell" class="{{ $urgencia($pedido->minutosRestantes()) }}">
                            {{ $restante($pedido->minutosRestantes()) }}
                        </td>
                        <td data-label="Acciones" role="cell" class="text-end">
                            <a href="{{ route('mostrador.index', ['codigo' => $pedido->codigo]) }}"
                               class="btn btn-sm cash-secondary">Ver pedido</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
