@extends('layouts.admin')

@section('content')
<link rel="stylesheet" href="{{ asset('assets/css/cervezas-responsive.css') }}">
    <h2 class="titulo-panel">Nueva Cerveza</h2>

    @if ($errors->any())
        <div class="alert alert-danger">
            <strong>Errores:</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('cervezas.store') }}" method="POST" enctype="multipart/form-data" class="beer-editor">
        @csrf

        @include('cervezas.partials.form')

        <div class="beer-editor-actions">
        <button type="submit" class="btn btn-solid"><i class="fas fa-save"></i> Guardar</button>
        <a href="{{ route('cervezas.index') }}" class="btn btn-cremita"><i class="fas fa-ban"></i> Cancelar</a>
        </div>
    </form>
@endsection
