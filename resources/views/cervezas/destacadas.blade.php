@extends('layouts.admin')

@section('content')
<link rel="stylesheet" href="{{ asset('assets/css/cervezas-responsive.css') }}">
<div class="beer-featured">
    <a href="{{ route('cervezas.index') }}" class="btn beer-featured-link beer-featured-back">
        <i class="fas fa-arrow-left" aria-hidden="true"></i> Volver al listado de cervezas
    </a>
    <h1 class="titulo-panel">Destacadas del home</h1>
    <p>El inicio muestra hasta {{ \App\Services\DestacadasHome::LIMITE_HOME }} cervezas disponibles. Si quedan lugares, se pueden completar automáticamente con cervezas vendidas en los últimos 30 días. Quitar una cerveza elimina su prioridad manual, aunque todavía puede aparecer por ventas.</p>

    @if (session('success'))
        <p class="alert alert-success" role="status">{{ session('success') }}</p>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <section class="dashboard-panel" aria-labelledby="featured-title">
        <div class="beer-catalog-heading">
            <h2 id="featured-title">Selección actual</h2>
            <button type="button" class="btn btn-detail-custom" id="featured-edit" aria-controls="featured-bulk" aria-expanded="false">Editar selección</button>
        </div>

        <div id="featured-current">
            <div class="table-responsive">
                <table class="table table-custom align-middle beer-featured-table">
                    <thead>
                        <tr><th scope="col">Posición</th><th scope="col">Cerveza</th><th scope="col">Acción</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($destacadas as $cerveza)
                            <tr>
                                <td>
                                    <div class="beer-featured-position">
                                        <span>{{ $loop->iteration }}</span>
                                        @if ($cerveza->imagen)
                                            <img src="{{ $cerveza->imagen }}" alt="" loading="lazy">
                                        @endif
                                    </div>
                                </td>
                                <th scope="row">
                                    <div class="beer-featured-product">
                                        {{ $cerveza->nombre }}
                                        @if ($posicionesHome->has($cerveza->id))
                                            <small>En el home · Puesto {{ $posicionesHome->get($cerveza->id) + 1 }}</small>
                                        @elseif ($cerveza->disponible <= 0)
                                            <small>Fuera del home · Sin unidades disponibles</small>
                                        @else
                                            <small>Fuera del home · Fuera de los tres cupos</small>
                                        @endif
                                    </div>
                                </th>
                                <td>
                                    <div class="beer-featured-actions">
                                        <button type="button" class="btn beer-featured-link" data-replace="{{ $cerveza->id }}" data-position="{{ $loop->iteration }}" aria-label="Reemplazar {{ $cerveza->nombre }}" aria-expanded="false" aria-controls="featured-replace-form">Reemplazar</button>
                                        <form method="POST" action="{{ route('cervezas.destacadas.update') }}">
                                            @csrf
                                            @method('PUT')
                                            <input type="hidden" name="accion" value="quitar">
                                            <input type="hidden" name="version" value="{{ $version }}">
                                            <input type="hidden" name="anterior" value="{{ $cerveza->id }}">
                                            <button type="submit" class="btn beer-featured-link" aria-label="Quitar {{ $cerveza->nombre }} de la selección manual">Quitar</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3">Todavía no elegiste destacadas manualmente.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <form id="featured-replace-form" class="beer-featured-replace" method="POST" action="{{ route('cervezas.destacadas.update') }}" hidden>
                @csrf
                @method('PUT')
                <input type="hidden" name="accion" value="reemplazar">
                <input type="hidden" name="version" value="{{ $version }}">
                <input type="hidden" name="anterior">
                <h3 id="featured-replace-title"></h3>
                <label for="featured-query" class="form-label">Buscar cerveza</label>
                <input type="search" class="form-control" id="featured-query" placeholder="Escribí el nombre">
                <label for="featured-candidate" class="form-label mt-2">Nueva cerveza</label>
                <select name="nueva" id="featured-candidate" class="form-select" required></select>
                <div class="beer-heading-actions mt-3">
                    <button type="button" class="btn beer-featured-link" id="featured-cancel-replace">Cancelar</button>
                    <button type="submit" class="btn btn-detail-custom">Confirmar reemplazo</button>
                </div>
            </form>
        </div>

        <form id="featured-bulk" method="POST" action="{{ route('cervezas.destacadas.update') }}" hidden>
            @csrf
            @method('PUT')
            <input type="hidden" name="accion" value="editar">
            <input type="hidden" name="version" value="{{ $version }}">
            <p>Guardá hasta {{ $limite }} cervezas en la selección manual.</p>
            <ol id="featured-rows" data-limit="{{ $limite }}" class="beer-featured-rows"></ol>
            <button type="button" class="btn beer-featured-link" id="featured-add">Agregar cerveza</button>
            <p id="featured-error" class="text-danger mt-2" role="alert"></p>
            <div class="beer-heading-actions">
                <button type="button" class="btn beer-featured-link" id="featured-cancel-edit">Cancelar</button>
                <button type="submit" class="btn btn-detail-custom">Guardar cambios</button>
            </div>
        </form>
    </section>
</div>

<template id="featured-options">
    @foreach ($catalogo as $cerveza)
        <option value="{{ $cerveza->id }}">{{ $cerveza->nombre }}@if ($cerveza->disponible <= 0) · Sin disponibilidad @endif</option>
    @endforeach
</template>
<template id="featured-row">
    <li>
        <label>
            <span class="visually-hidden">Cerveza destacada</span>
            <select name="cervezas[]" class="form-select" required></select>
        </label>
        <div class="beer-heading-actions">
            <button type="button" class="btn beer-featured-link" data-move="up">Subir</button>
            <button type="button" class="btn beer-featured-link" data-move="down">Bajar</button>
            <button type="button" class="btn beer-featured-link" data-remove>Quitar</button>
        </div>
    </li>
</template>
<script src="{{ asset('assets/js/destacadas-home.js') }}" defer></script>
@endsection
