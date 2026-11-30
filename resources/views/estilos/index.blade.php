@extends('layouts.admin')

@section('content')
<link rel="stylesheet" href="{{ asset('assets/css/catalogo-mobile.css') }}">
        <h2 class="titulo-panel">Estilos</h2>
        <a href="{{ route('estilos.create') }}" class="btn btn-detail-custom mb-3">
            <i class="fas fa-plus"></i> Nuevo Estilo
        </a>
        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        {{-- Filtros --}}
        <form method="GET" action="{{ route('estilos.index') }}" class="row g-3 mb-4 align-items-end">
            <div class="col-md-4">
                <label for="nombre" class="form-label">Nombre</label>
                <input type="text" name="nombre" id="nombre" class="form-control" value="{{ request('nombre') }}">
            </div>
            <div class="col-md-4">
                <label for="tipo_fermentacion_id" class="form-label">Tipo de Fermentación</label>
                <select name="tipo_fermentacion_id" id="tipo_fermentacion_id" class="form-select">
                    <option value="">— Todos —</option>
                    @foreach ($tipoFermentaciones as $tipo)
                        <option value="{{ $tipo->id }}" {{ request('tipo_fermentacion_id') == $tipo->id ? 'selected' : '' }}>
                            {{ $tipo->nombre }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <button type="submit" class="btn btn-detail-custom me-2">Filtrar</button>
                <a href="{{ route('estilos.index') }}" class="btn btn-secondary">Limpiar</a>
            </div>
        </form>
        <div class="table-responsive">
            <table role="table" class="catalog-records mobile-records table table-striped table-custom align-middle text-center">
                <thead role="rowgroup">
                    <tr role="row">
                        <th scope="col" role="columnheader">#</th>
                        <th scope="col" role="columnheader">Nombre</th>
                        <th scope="col" role="columnheader">Tipo Fermentación</th>
                        <th scope="col" role="columnheader">Descripción</th>
                        <th scope="col" role="columnheader">Acciones</th>
                    </tr>
                </thead>
                <tbody role="rowgroup">
                    @foreach ($estilos as $estilo)
                        <tr role="row">
                            <td data-label="ID" role="cell">{{ $estilo->id }}</td>
                            <td data-label="Nombre" role="cell" style="max-width: 150px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="{{ $estilo->nombre }}">
                                {{ $estilo->nombre }}
                            </td>
                            <td data-label="Fermentación" role="cell" style="max-width: 180px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="{{ $estilo->tipoFermentacion->nombre ?? '' }}">
                                {{ $estilo->tipoFermentacion->nombre ?? '' }}
                            </td>
                            <td data-label="Descripción" role="cell" style="max-width: 200px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="{{ $estilo->descripcion }}">
                                {{ $estilo->descripcion }}
                            </td>
                            <td data-label="Acciones" role="cell">
<div class="catalog-actions">
                                <a href="{{ route('estilos.edit', $estilo->id) }}" class="btn btn-sm btn-edit-custom" title="Editar">
                                    <i class="fas fa-edit"></i>
                                </a>

                                <button type="button" class="btn btn-sm btn-delete-custom" data-bs-toggle="modal"
                                    data-bs-target="#modalEliminar" data-delete-url="{{ route('estilos.destroy', $estilo) }}" data-id="{{ $estilo->id }}"
                                    data-nombre="{{ $estilo->nombre }}" title="Eliminar">
                                    <i class="fas fa-trash"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-detail-custom" data-bs-toggle="modal"
                                    data-bs-target="#detalleModal{{ $estilo->id }}" title="Ver Detalle">
                                    <i class="fas fa-info-circle"></i>
                                </button>
                            
</div>
</td>
                            
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @foreach ($estilos as $estilo)
            @include('estilos.partials.modal-detalle', ['estilo' => $estilo])
        @endforeach


        <div class="d-flex justify-content-center my-3">
            {{ $estilos->links() }}
        </div>


    <div class="modal fade" id="modalEliminar" tabindex="-1" aria-labelledby="modalEliminarLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalEliminarLabel">¿Eliminar estilo?</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    ¿Estás seguro de que deseas eliminar el estilo <strong id="nombreEstilo"></strong>?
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

            modalEliminar.querySelector('#nombreEstilo').textContent = nombre;
            modalEliminar.querySelector('#formEliminar').action = button.dataset.deleteUrl;
        });
    </script>
@endsection
