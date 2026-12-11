@extends('layouts.admin')

@section('content')
<h2 class="titulo-panel">Promociones</h2>
@if (session('success'))
    <p class="alert alert-success">{{ session('success') }}</p>
@endif
<a href="{{ route('promociones.nueva') }}" class="btn btn-detail-custom mb-3">Nueva promoción</a>
<div class="table-responsive">
    <table class="table">
        <thead><tr><th>Promoción</th><th>Descuento</th><th>Estado</th><th>Acciones</th></tr></thead>
        <tbody>
        @forelse ($promociones as $promo)
            @php
                $estado = !$promo->habilitada ? 'Desactivada' : (now()->gte($promo->hasta) ? 'Vencida' : (now()->lt($promo->desde) ? 'Programada' : 'Vigente'));
            @endphp
            <tr>
                <td>{{ $promo->nombre }}</td><td>{{ $promo->porcentaje }}%</td><td>{{ $estado }}</td>
                <td>
                    @if ($promo->habilitada)
                        <a class="btn btn-outline-secondary" href="{{ route('promociones.editar', $promo->id) }}">Editar</a>
                        <form class="d-inline" method="POST" action="{{ route('promociones.desactivar', $promo->id) }}">
                            @csrf
                            @method('PATCH')
                            <button class="btn btn-outline-danger">Desactivar</button>
                        </form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="4">Todavía no hay promociones grupales.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $promociones->links() }}
@if ($anteriores->isNotEmpty())
    <h3>Ofertas individuales anteriores</h3>
    <ul class="list-group">
        @foreach ($anteriores as $cerveza)
            <li class="list-group-item d-flex justify-content-between align-items-center gap-2">
                {{ $cerveza->nombre }}
                <form method="POST" action="{{ route('promociones.desactivar-anterior', $cerveza->id) }}">
                    @csrf
                    @method('PATCH')
                    <button class="btn btn-outline-danger">Desactivar oferta</button>
                </form>
            </li>
        @endforeach
    </ul>
@endif
@endsection
