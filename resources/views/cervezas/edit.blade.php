@extends('layouts.admin')

@section('content')
<link rel="stylesheet" href="{{ asset('assets/css/cervezas-responsive.css') }}">
    <h2 class="mb-4">Editar Cerveza</h2>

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

    <form action="{{ route('cervezas.update', $cerveza) }}" method="POST" enctype="multipart/form-data" class="beer-editor">
        @csrf
        @method('PUT')

        @include('cervezas.partials.edit_form', ['cerveza' => $cerveza])

        <div class="beer-editor-actions">
        <button type="submit" class="btn btn-solid">Actualizar</button>
        <a href="{{ route('cervezas.index') }}" class="btn btn-cremita"> Cancelar </a>
        </div>
    </form>
@endsection
