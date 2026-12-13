@extends('layouts.admin')

@section('content')
<h2 class="titulo-panel">{{ $promocion ? 'Editar promoción' : 'Nueva promoción' }}</h2>
@if ($errors->any())
    <ul class="alert alert-danger list-unstyled" role="alert">
        @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
        @endforeach
    </ul>
@endif
@php
    $local = fn ($fecha) => $fecha
        ? \Carbon\CarbonImmutable::parse($fecha, config('app.timezone'))->setTimezone('America/Argentina/Buenos_Aires')->format('Y-m-d\TH:i')
        : '';
    $elegidos = (array) old('productos', $seleccion);
@endphp
<form id="form-promocion" method="POST" action="{{ $promocion ? route('promociones.actualizar', $promocion->id) : route('promociones.guardar') }}">
    @csrf
    @if ($promocion)
        @method('PUT')
    @endif
    <div class="mb-3">
        <label class="form-label" for="nombre">Nombre</label>
        <input class="form-control" id="nombre" name="nombre" maxlength="100" required value="{{ old('nombre', $promocion->nombre ?? '') }}">
    </div>
    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <label class="form-label" for="porcentaje">Descuento (%)</label>
            <input class="form-control" type="number" id="porcentaje" name="porcentaje" min="1" max="99" required value="{{ old('porcentaje', $promocion->porcentaje ?? '') }}">
        </div>
        <div class="col-md-4">
            <label class="form-label" for="desde">Desde</label>
            <input class="form-control" type="datetime-local" id="desde" name="desde" required value="{{ old('desde', $local($promocion->desde ?? null)) }}">
        </div>
        <div class="col-md-4">
            <label class="form-label" for="hasta">Hasta</label>
            <input class="form-control" type="datetime-local" id="hasta" name="hasta" required value="{{ old('hasta', $local($promocion->hasta ?? null)) }}">
        </div>
        <small>Horario de Argentina.</small>
    </div>
    <div class="row g-3">
        <section class="col-lg-6">
            <div class="card p-3">
                <h3 class="h5">Cervezas de la promoción</h3>
                <label for="buscar-producto" class="form-label">Buscar cerveza</label>
                <input type="search" id="buscar-producto" class="form-control mb-2">
                <label for="filtrar-marca" class="form-label">Marca</label>
                <select id="filtrar-marca" class="form-select mb-3">
                    <option value="">Todas las marcas</option>
                    @foreach ($marcas as $marca)
                        <option value="{{ $marca->id }}">{{ $marca->nombre }}</option>
                    @endforeach
                </select>
                <label class="mb-2"><input type="checkbox" id="seleccionar-resultados"> Seleccionar resultados</label>
                <div id="productos-promocion" class="overflow-auto" style="max-height: 22rem">
                    @foreach ($cervezas as $cerveza)
                        <label class="d-block border-top p-2" data-marca="{{ $cerveza->marca_id }}" data-nombre="{{ $cerveza->nombre }}" data-precio="{{ $cerveza->precio }}">
                            <input type="checkbox" name="productos[]" value="{{ $cerveza->id }}" @checked(in_array($cerveza->id, $elegidos))>
                            {{ $cerveza->nombre }}
                        </label>
                    @endforeach
                </div>
                <p class="mb-0 mt-2" id="total-productos" role="status"></p>
            </div>
        </section>
        <section class="col-lg-6">
            <div class="card p-3">
                <h3 class="h5">Vista previa de precios</h3>
                <div class="table-responsive">
                    <table class="table table-striped table-custom align-middle">
                        <thead><tr><th>Producto</th><th>Precio habitual</th><th>Precio final</th></tr></thead>
                        <tbody id="precios-promocion"></tbody>
                    </table>
                </div>
            </div>
        </section>
    </div>
    <div class="d-flex justify-content-end gap-2 mt-3">
        <a class="btn btn-cremita" href="{{ route('promociones.index') }}">Cancelar</a>
        <button class="btn btn-solid"><i class="fas fa-save" aria-hidden="true"></i> {{ $promocion ? 'Guardar cambios' : 'Publicar promoción' }}</button>
    </div>
</form>
<script src="{{ asset('assets/js/promociones.js') }}" defer></script>
@endsection
