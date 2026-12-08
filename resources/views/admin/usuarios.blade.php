@extends('layouts.admin')

@section('title', 'Usuarios')

@php
    $etiquetaRol = [
        'cliente' => ['texto' => 'Cliente', 'clase' => 'bg-secondary'],
        'empleado' => ['texto' => 'Empleado', 'clase' => 'bg-info text-dark'],
        'admin' => ['texto' => 'Administrador', 'clase' => 'bg-dark'],
    ];
    $yo = auth()->user();
@endphp

@section('content')
<link rel="stylesheet" href="{{ asset('assets/css/admin-users.css') }}">
<div class="users-page">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-1">
        <div>
            <h1 class="titulo-panel mb-1">Usuarios</h1>
            <p class="text-muted mb-0">Clientes y personal de Beervana.</p>
        </div>
        <button type="button" class="btn btn-dark" data-bs-toggle="modal" data-bs-target="#modal-crear">
            <i class="fas fa-user-plus me-1"></i> Agregar usuario
        </button>
    </div>

    @if (session('exito'))
        <div class="alert alert-success mt-3">{{ session('exito') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger mt-3">{{ session('error') }}</div>
    @endif

    <form method="GET" action="{{ route('usuarios.index') }}" class="users-search">
        <div class="users-search-field">
            <label for="q" class="form-label">Buscar por nombre o correo</label>
            <input type="text" name="q" id="q" value="{{ $buscado }}" class="form-control"
                   placeholder="Nombre o correo electrónico" autocomplete="off">
        </div>
        <div class="users-search-button">
            <button class="btn btn-dark w-100" type="submit">Buscar</button>
        </div>
        @if ($buscado !== '')
            <div class="users-search-button">
                <a href="{{ route('usuarios.index') }}" class="btn btn-outline-secondary w-100">Limpiar</a>
            </div>
        @endif
    </form>

    {{-- ── Personal: los que entran al panel ──────────────────────────────── --}}
    <h2 class="h5">
        Personal <span class="badge bg-dark">{{ $personal->total() }}</span>
    </h2>
    <p class="text-muted small">
        Empleados y administradores con acceso al panel.
    </p>

    @if ($personal->isEmpty())
        <p class="text-muted fst-italic">No hay resultados.</p>
    @else
        <div class="table-responsive mb-5">
            <table class="table table-striped table-custom align-middle users-table">
                <thead >
                    <tr>
                        <th scope="col">Usuario</th>
                        <th>Rol actual</th>
                        <th class="users-role-column">Cambiar rol</th>
                        <th class="users-actions-column">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($personal as $usuario)
                        @php
                            $motivoRol = $yo->motivoNoPuedeCambiarRol($usuario);
                            $motivoEditar = $yo->motivoNoPuedeEditar($usuario);
                            $motivoBloquear = $yo->motivoNoPuedeBloquear($usuario);
                            $motivoEliminar = $yo->motivoNoPuedeEliminar($usuario);
                        @endphp
                        <tr @class(['table-warning' => $usuario->estaBloqueado()])>
                            <td data-label="Usuario" class="users-identity">
                                <strong>{{ $usuario->name }}</strong>
                                <small class="users-email">{{ $usuario->email }}</small>
                                @if ($usuario->esSuperAdmin())
                                    <span class="badge bg-warning text-dark ms-1">Super admin</span>
                                @endif
                                @if ($usuario->id === $yo->id)
                                    <span class="badge bg-light text-dark ms-1">Vos</span>
                                @endif
                                @if ($usuario->estaBloqueado())
                                    <span class="badge bg-danger ms-1"
                                          title="Bloqueado el {{ $usuario->bloqueado_en->format('d/m/Y H:i') }}">
                                        Bloqueado
                                    </span>
                                @endif
                                @if ($usuario->cobros_count)
                                    <div class="text-muted small">{{ $usuario->cobros_count }} cobro(s) registrado(s)</div>
                                @endif
                            </td>
                            <td data-label="Rol actual">
                                <span class="badge {{ $etiquetaRol[$usuario->rol]['clase'] }}">
                                    {{ $etiquetaRol[$usuario->rol]['texto'] }}
                                </span>
                            </td>
                            <td data-label="Cambiar rol">
                                @if ($motivoRol)
                                    {{-- El selector no aparece siquiera: el backend igual lo
                                         rechaza, pero ofrecer algo que va a fallar confunde. --}}
                                    <small class="text-muted fst-italic">{{ $motivoRol }}</small>
                                @else
                                    @include('admin.partials.form-rol', ['usuario' => $usuario])
                                @endif
                            </td>
                            <td data-label="Acciones">
                                <div class="users-actions">
                                    @unless ($motivoEditar)
                                        <button type="button" class="btn btn-sm btn-outline-secondary"
                                                data-bs-toggle="modal" data-bs-target="#modal-editar-{{ $usuario->id }}"
                                                aria-label="Editar datos de {{ $usuario->name }}" title="Editar datos de {{ $usuario->name }}">
                                            <i class="fas fa-pen"></i>
                                        </button>
                                    @endunless

                                    @unless ($motivoBloquear)
                                        @include('admin.partials.boton-bloqueo', ['usuario' => $usuario])
                                    @endunless

                                    @if ($motivoEliminar)
                                        {{-- Se muestra apagado y con el motivo al pasar el mouse:
                                             si el botón desapareciera quedaría la duda de si existe. --}}
                                        <button type="button" class="btn btn-sm btn-outline-danger" disabled
                                                aria-label="Eliminar cuenta: {{ $motivoEliminar }}" title="{{ $motivoEliminar }}">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    @else
                                        <button type="button" class="btn btn-sm btn-outline-danger users-action"
                                            data-bs-toggle="modal" data-bs-target="#modal-accion-usuario"
                                            data-user-action="eliminar" data-user-name="{{ $usuario->name }}"
    data-user-email="{{ $usuario->email }}" data-user-role="{{ ['admin' => 'Administrador', 'empleado' => 'Empleado', 'cliente' => 'Cliente'][$usuario->rol] ?? $usuario->rol }}"
                                            data-action-url="{{ route('usuarios.destroy', $usuario) }}"
                                            aria-label="Eliminar cuenta de {{ $usuario->name }}" title="Eliminar cuenta">
                                            <i class="fas fa-trash" aria-hidden="true"></i>
                                        </button>
                                    @endif
                                </div>

                                @if ($motivoEditar && $motivoBloquear)
                                    <small class="text-muted fst-italic d-block mt-1">{{ $motivoEditar }}</small>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $personal->links() }}
    @endif

    {{-- ── Clientes: sin acceso al panel ──────────────────────────────────── --}}
    <h2 class="h5">
        Clientes <span class="badge bg-secondary">{{ $clientes->total() }}</span>
    </h2>
    <p class="text-muted small">
        Cuentas de la tienda. Podés bloquear su acceso sin eliminar su historial.
    </p>

    @if ($clientes->isEmpty())
        <p class="text-muted fst-italic">No hay resultados.</p>
    @else
        <div class="table-responsive">
            <table class="table table-striped table-custom align-middle users-table">
                <thead >
                    <tr>
                        <th scope="col">Usuario</th>
                        <th>Registrado</th>
                        <th>Estado</th>
                        <th class="users-actions-column">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($clientes as $usuario)
                        @php $motivoBloquear = $yo->motivoNoPuedeBloquear($usuario); @endphp
                        <tr @class(['table-warning' => $usuario->estaBloqueado()])>
                            <td data-label="Usuario" class="users-identity"><strong>{{ $usuario->name }}</strong><small class="users-email">{{ $usuario->email }}</small></td>
                            <td data-label="Registrado"><small>{{ $usuario->created_at?->format('d/m/Y') }}</small></td>
                            <td data-label="Estado">
                                @if ($usuario->estaBloqueado())
                                    <span class="badge bg-danger">Bloqueado</span>
                                    <div class="text-muted small">
                                        desde el {{ $usuario->bloqueado_en->format('d/m/Y H:i') }}
                                    </div>
                                @else
                                    <span class="badge bg-success">Activo</span>
                                @endif
                            </td>
                            <td data-label="Acciones">
                                @if ($motivoBloquear)
                                    <small class="text-muted fst-italic">{{ $motivoBloquear }}</small>
                                @else
                                    @include('admin.partials.boton-bloqueo', ['usuario' => $usuario])
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $clientes->links() }}
    @endif
</div>

{{-- ── Modales ────────────────────────────────────────────────────────────
     Van fuera de las tablas: un <div> suelto dentro de un <tbody> es HTML
     inválido y el navegador lo saca de la tabla por su cuenta, con lo que el
     modal termina en cualquier lado. --}}
@include('admin.partials.modal-usuario', ['modo' => 'crear', 'usuario' => null])
@include('admin.partials.modal-accion-usuario')

@foreach ($personal as $usuario)
    @unless ($yo->motivoNoPuedeEditar($usuario))
        @include('admin.partials.modal-usuario', ['modo' => 'editar', 'usuario' => $usuario])
    @endunless
@endforeach

<script>
    // Si la validación falló, la respuesta fue un redirect y el modal quedó
    // cerrado con los errores adentro. Se reabre el que corresponde para que la
    // persona vea qué campo corregir en vez de una pantalla sin explicación.
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.users-modal[data-abrir="1"]').forEach(function (el) {
            bootstrap.Modal.getOrCreateInstance(el).show();
        });
    });
</script>
@endsection
