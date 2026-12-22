@extends('layouts.admin')
@section('content')
<link rel="stylesheet" href="{{ asset('assets/css/promociones-panel.css') }}?v=20261222-4">
<section class="bv-promos" aria-labelledby="promos-title">
    <header>
        <h1 id="promos-title">Promociones</h1>
        <a class="bv-promo-btn" href="{{ route('promociones.nueva') }}"><i class="fas fa-plus" aria-hidden="true"></i> Nueva promoción</a>
    </header>
    @if(session('success')) <p class="alert alert-success mt-3" role="status">{{ session('success') }}</p> @endif
    @error('estado') <p class="alert alert-warning mt-3" role="alert">{{ $message }}</p> @enderror
    <nav class="bv-promo-filters" aria-label="Estado de las promociones">
        @foreach($filtros as $clave=>$texto)
            <a href="{{ route('promociones.index', ['estado'=>$clave]) }}" @if($filtro === $clave) aria-current="page" @endif>{{ $texto }}</a>
        @endforeach
    </nav>
    <div class="bv-promo-list" role="table" aria-label="Promociones">
        <div role="row" class="bv-promo-head">
            @foreach(['Promoción','Descuento','Estado','Acciones'] as $col)
                <span role="columnheader">{{ $col }}</span>
            @endforeach
        </div>
        @foreach($promociones as $promo)
            <div role="row" class="bv-promo-row">
                <span role="cell"><button type="button" class="bv-ver-detalle" aria-expanded="false"
                    aria-controls="detalle-{{ $promo->id }}">{{ $promo->nombre }}</button></span>
                <span role="cell">{{ $promo->porcentaje }}%</span>
                <span role="cell" class="bv-state {{ $promo->estado }}">{{ ucfirst($promo->estado) }}</span>
                <div role="cell" class="bv-promo-actions">
                    @if($promo->habilitada)
                        <a class="bv-promo-btn" href="{{ route('promociones.editar',$promo->id) }}"><i class="fas fa-pen" aria-hidden="true"></i> Editar</a>
                    @endif
                    @if(in_array($promo->estado, ['vigente','programada'], true))
                        <button class="bv-promo-btn bv-off" type="button"
                            data-bs-toggle="modal" data-bs-target="#desactivarPromocion" data-nombre="{{ $promo->nombre }}"
                            data-url="{{ route('promociones.desactivar',['id'=>$promo->id,'estado'=>$filtro]) }}">Desactivar</button>
                        <span class="bv-bloqueado" tabindex="0" aria-label="Para eliminar esta promoción, primero debés desactivarla.">
                            <button type="button" class="bv-promo-btn bv-trash" disabled aria-label="Eliminar promoción"><i class="fas fa-trash" aria-hidden="true"></i></button>
                        </span>
                    @else
                    <button class="bv-promo-btn bv-trash" type="button" title="Eliminar promoción" aria-label="Eliminar {{ $promo->nombre }}"
                        data-bs-toggle="modal" data-bs-target="#borrarPromo" data-nombre="{{ $promo->nombre }}"
                        data-estado="{{ ucfirst($promo->estado) }}" data-descuento="{{ $promo->porcentaje }}"
                        data-url="{{ route('promociones.eliminar',['id'=>$promo->id,'estado'=>$filtro]) }}">
                        <i class="fas fa-trash" aria-hidden="true"></i>
                    </button>
                    @endif
                </div>
                @php
                    $zona = 'America/Argentina/Buenos_Aires';
                    $inicio = \Carbon\Carbon::parse($promo->desde)->tz($zona);
                    $fin = \Carbon\Carbon::parse($promo->hasta)->tz($zona);
                @endphp
                <div role="cell" class="bv-detalle" id="detalle-{{ $promo->id }}" hidden>
                    <table aria-label="Detalle de {{ $promo->nombre }}">
                        <thead><tr>
                            @foreach(['Inicio' => $inicio, 'Fin' => $fin] as $etiqueta => $fecha)
                                <th colspan="2"><span class="bv-fecha"><b>{{ $etiqueta }}</b>
                                    <span>{{ $fecha->format('d/m/Y') }}</span><span>{{ $fecha->format('H:i') }}</span>
                                </span></th>
                            @endforeach
                        </tr></thead>
                        <tbody>
                            @forelse($promo->filas as $fila)
                                <tr>
                                    <td colspan="2">@if(!empty($fila['marca']))<b>{{ $fila['marca'] }}</b> – @endif{{ $fila['nombre'] }}</td>
                                    @if(isset($fila['original'], $fila['final']))
                                        <td class="bv-antes"><del><span class="visually-hidden">Precio original </span>$ {{ number_format($fila['original'], 2, ',', '.') }}</del></td>
                                        <td class="bv-ahora"><span class="visually-hidden">Con descuento </span>$ {{ number_format($fila['final'], 2, ',', '.') }}</td>
                                    @else
                                        <td colspan="2" class="bv-sin-precio">Sin precio registrado</td>
                                    @endif
                                </tr>
                            @empty
                                <tr><td colspan="4">Sin registro histórico de cervezas.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endforeach
    </div>
    @if($promociones->isEmpty()) <p class="mt-3">No hay promociones para este filtro.</p> @endif
    {{ $promociones->links() }}
</section>
<div class="modal fade users-modal" id="borrarPromo" tabindex="-1"
    aria-labelledby="promo-info-titulo" aria-describedby="promo-info-mensaje" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" method="POST" id="borrarPromoForm">
            @csrf
            <input type="hidden" name="_method" value="DELETE" >
            <div class="modal-header">
                <h5 class="modal-title" id="promo-info-titulo">Eliminar promoción</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="modal-account">
                    <span class="modal-account-avatar" id="promo-info-iniciales" aria-hidden="true"></span>
                    <div class="modal-account-data"><strong id="promo-info-nombre"></strong><small id="promo-info-email"></small></div>
                    <span class="modal-account-role" id="promo-info-rol"></span>
                </div>
                <p class="mb-0" id="promo-info-mensaje"></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-danger" id="borrar-promo-confirmar" disabled>Eliminar</button>
            </div>
        </form>
    </div>
</div>
<script>
document.querySelector('.bv-promo-list').addEventListener('click', event => {
    const row = event.target.closest('.bv-promo-row');
    if (!row || event.target.closest('.bv-promo-actions, .bv-detalle')) return;
    const button = row.querySelector('.bv-ver-detalle');
    const detail = row.querySelector('.bv-detalle');
    detail.hidden = !detail.hidden;
    button.setAttribute('aria-expanded', String(!detail.hidden));
});

document.getElementById('borrarPromo').addEventListener('show.bs.modal', event => {
    const {nombre, estado, descuento, url} = event.relatedTarget.dataset;
    const form = document.getElementById('borrarPromoForm');
    form.action = url;
    document.getElementById('promo-info-nombre').textContent = nombre;
    document.getElementById('promo-info-iniciales').textContent = nombre.trim().split(/\s+/).slice(0,2).map(p=>p[0]).join('').toUpperCase();
    document.getElementById('promo-info-email').textContent = descuento + ' % de descuento';
    document.getElementById('promo-info-rol').textContent = estado;
    document.getElementById('promo-info-mensaje').textContent = '¿Querés eliminar esta promoción? Esta acción no se puede deshacer.';
    document.getElementById('borrar-promo-confirmar').disabled = false;
});
document.getElementById('borrarPromoForm').addEventListener('submit', () => {
    document.getElementById('borrar-promo-confirmar').disabled = true;
});
</script>
@if ($anteriores->isNotEmpty())
    <h3>Ofertas individuales anteriores</h3>
    <ul class="list-group">
        @foreach ($anteriores as $cerveza)
            <li class="list-group-item d-flex justify-content-between align-items-center gap-2">
                {{ $cerveza->nombre }}
                <button type="button" class="btn btn-sm btn-delete-custom" data-bs-toggle="modal"
                    data-bs-target="#desactivarPromocion" data-nombre="{{ $cerveza->nombre }}"
                    data-url="{{ route('promociones.desactivar-anterior', $cerveza->id) }}">Desactivar oferta</button>
            </li>
        @endforeach
    </ul>
@endif
<div class="modal fade" id="desactivarPromocion" tabindex="-1" aria-labelledby="desactivarPromocionTitulo" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="desactivarPromocionTitulo">¿Desactivar oferta?</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">¿Querés desactivar la oferta <strong id="desactivarPromocionNombre"></strong>?</div>
            <div class="modal-footer">
                <button type="button" class="btn btn-edit-custom" data-bs-dismiss="modal">Cancelar</button>
                <form method="POST" id="desactivarPromocionForm">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn btn-delete-custom">Desactivar</button>
                </form>
            </div>
        </div>
    </div>
</div>
<script>
    document.getElementById('desactivarPromocion').addEventListener('show.bs.modal', event => {
        const { nombre, url } = event.relatedTarget.dataset;
        document.getElementById('desactivarPromocionNombre').textContent = nombre;
        document.getElementById('desactivarPromocionForm').action = url;
    });
</script>
@endsection
