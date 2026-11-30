@extends('layouts.admin')

@section('content')
<link rel="stylesheet" href="{{ asset('assets/css/catalogo-mobile.css') }}">
        <h2 class="titulo-panel">Listado de Fermentaciones</h2>
        <a href="{{ route('tipo-fermentaciones.create') }}" class="btn btn-detail-custom mb-3">
            <i class="fas fa-plus"></i> Nuevo Tipo de Fermentación
        </a>

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        <div class="table-responsive">
            <table role="table" class="catalog-records mobile-records table table-striped table-custom align-middle text-center">
                <thead role="rowgroup">
                    <tr role="row">
                        <th scope="col" role="columnheader">#</th>
                        <th scope="col" role="columnheader">Nombre</th>
                        <th scope="col" role="columnheader">Levadura</th>
                        <th scope="col" role="columnheader">Temperatura</th>
                        <th scope="col" role="columnheader">Tiempo</th>
                        <th scope="col" role="columnheader">Descripción</th>
                        <th scope="col" role="columnheader">Acciones</th>
                    </tr>
                </thead>
                <tbody role="rowgroup">
                    @foreach ($tiposFermentacion as $tipo)
                        <tr role="row">
                            <td data-label="ID" role="cell">{{ $tipo->id }}</td>
                            <td data-label="Nombre" role="cell" style="max-width: 150px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="{{ $tipo->nombre }}">{{ $tipo->nombre }}</td>
                            <td data-label="Levadura" role="cell" style="max-width: 180px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="{{ $tipo->levadura }}">{{ $tipo->levadura }}</td>
                            <td data-label="Temperatura" role="cell">{{ $tipo->temperatura }}</td>
                            <td data-label="Tiempo" role="cell">{{ $tipo->tiempo }}</td>
                            <td data-label="Descripción" role="cell" style="max-width: 200px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="{{ $tipo->descripcion }}">{{ $tipo->descripcion }}</td>
                            <td data-label="Acciones" role="cell">
<div class="catalog-actions">
                                <a href="{{ route('tipo-fermentaciones.edit', $tipo->id) }}" class="btn btn-sm btn-edit-custom" title="Editar">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <button type="button" class="btn btn-sm btn-delete-custom" data-bs-toggle="modal"
                                    data-bs-target="#modalEliminar" data-delete-url="{{ route('tipo-fermentaciones.destroy', $tipo) }}" data-id="{{ $tipo->id }}"
                                    data-nombre="{{ $tipo->nombre }}" title="Eliminar">
                                    <i class="fas fa-trash"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-detail-custom" data-bs-toggle="modal"
                                    data-bs-target="#detalleModal{{ $tipo->id }}" title="Ver Detalle">
                                    <i class="fas fa-info-circle"></i>
                                </button>
                            
</div>
</td>
                            <!-- Modal Detalle -->
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @foreach ($tiposFermentacion as $tipo)
            @include('tipo-fermentaciones.partials.modal-detalle', ['tipo' => $tipo])
        @endforeach


        <div class="modal fade" id="modalEliminar" tabindex="-1" aria-labelledby="modalEliminarLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="modalEliminarLabel">¿Eliminar tipo de fermentación?</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body">
                        ¿Estás seguro de que deseas eliminar el tipo de fermentación <strong id="nombreFermentacion"></strong>?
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

    {{-- Script para el modal --}}
    <script>
        const modalEliminar = document.getElementById('modalEliminar');
        modalEliminar.addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            const id = button.getAttribute('data-id');
            const nombre = button.getAttribute('data-nombre');

            modalEliminar.querySelector('#nombreFermentacion').textContent = nombre;
            modalEliminar.querySelector('#formEliminar').action = button.dataset.deleteUrl;
        });
    </script>
@endsection
