@extends('layouts.admin')

@section('content')
<link rel="stylesheet" href="{{ asset('assets/css/cervezas-responsive.css') }}">
<div class="beer-catalog">
<div class="beer-catalog-heading">
    <h2 class="titulo-panel"><span class="beer-desktop-label">Listado de </span>Cervezas</h2>

    <div class="beer-heading-actions">
        <a href="{{ route('cervezas.destacadas.index') }}" class="btn beer-featured-link">
            <i class="far fa-star" aria-hidden="true"></i> Destacadas del home
        </a>
        <a href="{{ route('cervezas.create') }}" class="btn btn-detail-custom">
            <i class="fas fa-plus" aria-hidden="true"></i> Nueva Cerveza
        </a>
    </div>
</div>
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    {{-- Filtros --}}
    <form method="GET" action="{{ route('cervezas.index') }}" class="row g-3 mb-4 align-items-end beer-filters">
        <div class="col-md-4">
            <label for="marca_id" class="form-label">Marca</label>
            <select name="marca_id" id="marca_id" class="form-select">
                <option value="">— Todas —</option>
                @foreach ($marcas as $marca)
                    <option value="{{ $marca->id }}" {{ request('marca_id') == $marca->id ? 'selected' : '' }}>
                        {{ $marca->nombre }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4">
            <label for="estilo_id" class="form-label">Estilo</label>
            <select name="estilo_id" id="estilo_id" class="form-select">
                <option value="">— Todos —</option>
                @foreach ($estilos as $estilo)
                    <option value="{{ $estilo->id }}" {{ request('estilo_id') == $estilo->id ? 'selected' : '' }}>
                        {{ $estilo->nombre }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4">
            <button class="btn btn-detail-custom me-2">
                <i class="fas fa-filter"></i> Filtrar
            </button>
            <a href="{{ route('cervezas.index') }}" class="btn btn-secondary">
                Limpiar
            </a>
        </div>
    </form>
    <div class="table-responsive">
        <table role="table" class="beer-records mobile-records table table-striped table-custom align-middle text-center">
            <thead role="rowgroup">
                <tr role="row">
                    <th scope="col" role="columnheader">#</th>
                    <th scope="col" role="columnheader">Nombre</th>
                    <th scope="col" role="columnheader">Marca</th>
                    <th scope="col" role="columnheader">Estilo</th>
                    <th scope="col" role="columnheader">Graduación</th>
                    <th scope="col" role="columnheader">Precio</th>
                    <th scope="col" role="columnheader">Stock</th>
                    <th scope="col" role="columnheader">Imagen</th>
                    <th scope="col" role="columnheader">Acciones</th>
                </tr>
            </thead>
            <tbody role="rowgroup">
                @foreach ($cervezas as $cerveza)
                    <tr role="row">
                        <td data-label="ID" role="cell" class="align-middle">{{ $cerveza->id }}</td>
                        <td data-label="Nombre" role="cell" class="align-middle">{{ $cerveza->nombre }}</td>
                        <td data-label="Marca" role="cell" class="align-middle">{{ $cerveza->marca->nombre ?? '-' }}<span class="beer-card-meta"> · {{ $cerveza->estilo->nombre ?? '-' }} · {{ $cerveza->graduacion }}%</span></td>
                        <td data-label="Estilo" role="cell" class="align-middle">{{ $cerveza->estilo->nombre ?? '-' }}</td>
                        <td data-label="Graduación" role="cell" class="align-middle">{{ $cerveza->graduacion }}%</td>
                        <td data-label="Precio" role="cell" class="align-middle">${{ number_format($cerveza->precio, 2) }}</td>
                        <td data-label="Stock" role="cell" class="align-middle"><span class="beer-card-stock-label">Stock: </span>{{ $cerveza->stock }}<span class="beer-card-meta"> unidades</span></td>
                        <td data-label="Imagen" role="cell">
                            @if($cerveza->imagen)
                                <img src="{{ $cerveza->imagen }}" alt="{{ $cerveza->nombre }}" loading="lazy" style="width: 100px; height: auto;">
                            @else
                                <span class="beer-no-image">Sin imagen</span>
                            @endif
                        </td>
                        <td data-label="Acciones" role="cell" class="align-middle">
                            <div class="beer-actions">
                            <a href="{{ route('cervezas.edit', $cerveza) }}" class="btn btn-sm btn-edit-custom" title="Editar {{ $cerveza->nombre }}" aria-label="Editar {{ $cerveza->nombre }}">
                                <i class="fas fa-edit"></i>
                            </a>

                            <button type="button" class="btn btn-sm btn-delete-custom" data-bs-toggle="modal"
                                data-bs-target="#modalEliminar" data-delete-url="{{ route('cervezas.destroy', $cerveza) }}" data-id="{{ $cerveza->id }}"
                                data-nombre="{{ $cerveza->nombre }}" title="Eliminar {{ $cerveza->nombre }}" aria-label="Eliminar {{ $cerveza->nombre }}">
                                <i class="fas fa-trash"></i>
                            </button>
                            <button type="button" class="btn btn-sm btn-detail-custom" data-bs-toggle="modal"
                                data-bs-target="#detalleModal{{ $cerveza->id }}" title="Ver detalle de {{ $cerveza->nombre }}" aria-label="Ver detalle de {{ $cerveza->nombre }}">
                                <i class="fas fa-info-circle"></i>
                            </button>
                        </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

</div>
    @foreach ($cervezas as $cerveza)
        @includeIf('cervezas.partials.modal_detalle', ['cerveza' => $cerveza])
    @endforeach
    <div class="beer-pagination-original">
        {{ $cervezas->links() }}
    </div>

    <div class="modal fade" id="modalEliminar" tabindex="-1" aria-labelledby="modalEliminarLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalEliminarLabel">¿Eliminar cerveza?</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                        aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    ¿Estás seguro de que deseas eliminar la cerveza <strong id="nombreCerveza"></strong>?
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-edit-custom" data-bs-dismiss="modal">Cancelar</button>
                    <form id="formEliminar" method="POST">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-delete-custom">Eliminar</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <script>
        const modalEliminar = document.getElementById('modalEliminar');
        modalEliminar.addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            const id = button.getAttribute('data-id');
            const nombre = button.getAttribute('data-nombre');

            const nombreSpan = modalEliminar.querySelector('#nombreCerveza');
            const form = modalEliminar.querySelector('#formEliminar');

            // Mostrar el nombre en el modal
            nombreSpan.textContent = nombre;

            // Setear la acción del formulario
            form.action = button.dataset.deleteUrl;
        });
    </script>
@endsection
