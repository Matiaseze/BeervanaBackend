@extends('layouts.admin')
@section('title', 'Costo de envío')
@section('content')
<link rel="stylesheet" href="{{ asset('assets/css/admin-config.css') }}">
<section class="config-page" aria-labelledby="config-title">
    <h1 id="config-title">Costo de envío</h1>
    <p class="config-subtitle">Lo que se le cobra al cliente cuando pide la entrega a domicilio.</p>

    @if(session('exito'))
        <div class="alert alert-success" role="status">{{ session('exito') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger" role="alert">Revisá el monto antes de guardar.</div>
    @endif

    <form method="POST" action="{{ route('admin.envio.update') }}" class="config-box">
        @csrf
        @method('PUT')
        <h2>Entrega a domicilio</h2>
        <label class="form-label" for="costo-envio">Monto</label>
        <div class="input-group">
            <span class="input-group-text" aria-hidden="true">$</span>
            <input id="costo-envio" name="costo_envio" type="number" step="0.01" min="0" max="999999.99"
                inputmode="decimal" required
                class="form-control @error('costo_envio') is-invalid @enderror"
                value="{{ old('costo_envio', number_format($costoEnvio, 2, '.', '')) }}"
                aria-describedby="costo-envio-ayuda">
            @error('costo_envio')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <p class="config-help" id="costo-envio-ayuda">
            Se aplica a los pedidos nuevos: los que ya se generaron conservan el monto que el cliente
            vio al confirmarlos. Quien elige retiro por el local no paga envío, sea cual sea este monto.
            Poner 0 deja el envío gratis.
        </p>
        <div class="config-actions">
            <button type="submit" class="btn config-primary">Guardar cambios</button>
        </div>
    </form>
</section>
@endsection
