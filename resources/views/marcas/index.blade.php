@extends('layouts.admin')

@section('content')
<link rel="stylesheet" href="{{ asset('assets/css/catalogo-mobile.css') }}">
    <h2 class="titulo-panel">Listado de Marcas</h2>
    <a href="{{ route('marcas.create') }}" class="btn btn-detail-custom mb-3">
        <i class="fas fa-plus"></i> Nueva Marca
    </a>
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
<div class="table-responsive">
    <table role="table" class="catalog-records catalog-brands mobile-records table table-striped table-custom align-middle text-center">
        <thead role="rowgroup">
            <tr role="row">
                <th scope="col" role="columnheader">#</th>
                <th scope="col" role="columnheader">Nombre</th>
                <th scope="col" role="columnheader">Acciones</th>
            </tr>
        </thead>
        <tbody role="rowgroup">
            @foreach ($marcas as $marca)
                <tr role="row">
                    <td data-label="ID" role="cell">{{ $marca->id }}</td>
                    <td data-label="Nombre" role="cell" class="brand-name">{{ $marca->nombre }}</td>
                    <td data-label="Acciones" role="cell">
<div class="catalog-actions">
                        <a href="{{ route('marcas.edit', $marca) }}" class="btn btn-sm btn-edit-custom">
                            <i class="fas fa-edit"></i>
                        </a>

                        <button type="button" class="btn btn-sm btn-delete-custom" data-bs-toggle="modal"
                            data-bs-target="#modalEliminar" data-delete-url="{{ route('marcas.destroy', $marca) }}" data-id="{{ $marca->id }}"
                            data-nombre="{{ $marca->nombre }}">
                            <i class="fas fa-trash"></i>
                        </button>
                    
</div>
</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
    <div class="d-flex justify-content-center my-3">
        {{ $marcas->links() }}
    </div>
    <div class="modal fade" id="modalEliminar" tabindex="-1" aria-labelledby="modalEliminarLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalEliminarLabel">¿Eliminar marca?</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    ¿Estás seguro de que deseas eliminar la marca <strong id="nombreMarca"></strong>?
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

            const nombreSpan = modalEliminar.querySelector('#nombreMarca');
            const form = modalEliminar.querySelector('#formEliminar');

            // Mostrar el nombre en el modal
            nombreSpan.textContent = nombre;

            // Setear la acción del formulario
            form.action = button.dataset.deleteUrl;
        });
    </script>
@endsection
