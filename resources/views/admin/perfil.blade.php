@extends('layouts.admin')
@section('title', 'Mi perfil')
@php
    $editando = request()->boolean('editar') || $errors->any();
    $rolPerfil = ['empleado' => 'Empleado', 'admin' => 'Administrador'][$usuario->rol] ?? $usuario->rol;
    $iniciales = collect(preg_split('/\s+/', trim($usuario->name)))->take(2)->map(fn ($parte) => mb_substr($parte, 0, 1))->implode('');
    $cambiandoClave = $errors->has('password') || $errors->has('password_actual') || $errors->has('password_confirmation');
@endphp
@section('content')
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('assets/css/admin-profile.css') }}">
<section class="profile-page" aria-labelledby="profile-title">
    <h1 id="profile-title">{{ $editando ? 'Editar mi perfil' : 'Mi perfil' }}</h1>
    <p class="profile-subtitle">Tus datos de acceso al panel.</p>
    @if(session('exito'))
        <div class="alert alert-success" role="status">{{ session('exito') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger" role="alert">Revisá los campos señalados antes de guardar.</div>
    @endif
    @if(!$editando)
        <div class="profile-identity">
            <span class="profile-avatar" aria-hidden="true">{{ mb_strtoupper($iniciales) }}</span>
            <div class="profile-identity-data">
                <strong>{{ $usuario->name }}</strong>
                <p>{{ $usuario->email }}</p>
                <div class="profile-badges"><span>{{ $rolPerfil }}</span>@if($usuario->esSuperAdmin())<span>Super admin</span>@endif</div>
            </div>
        </div>
        <div class="profile-box">
            <h2>Detalles de la cuenta</h2>
            <dl class="profile-data">
                <dt>Nombre</dt><dd>{{ $usuario->name }}</dd>
                <dt>Correo electrónico</dt><dd>{{ $usuario->email }}</dd>
            </dl>
            <p class="profile-help">El rol se administra desde Usuarios.</p>
            <a href="{{ route('perfil.edit', ['editar' => 1]) }}" class="btn profile-primary">Editar mis datos</a>
        </div>
        
    @else
        <a class="profile-back" href="{{ route('perfil.edit') }}">← Volver a mi perfil</a>
        <div class="profile-badges mb-3"><span>Rol: {{ $rolPerfil }}</span>@if($usuario->esSuperAdmin())<span>Super admin</span>@endif</div>
        <form method="POST" action="{{ route('perfil.update') }}" class="profile-box">
            @csrf
            @method('PUT')
            <h2>Datos personales</h2>
            <div class="mb-3">
                <label class="form-label" for="profile-name">Nombre</label>
                <input id="profile-name" name="name" type="text" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $usuario->name) }}" required autocomplete="name">
                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="mb-4">
                <label class="form-label" for="profile-email">Correo electrónico</label>
                <input id="profile-email" name="email" type="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $usuario->email) }}" required autocomplete="email">
                <p class="profile-help">Usás este correo para iniciar sesión.</p>
                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <details class="profile-password-section" @if($cambiandoClave) open @endif>
                <summary>Cambiar contraseña</summary>
                <p class="profile-help">Completá estos campos solo si querés cambiarla. Mínimo 8 caracteres.</p>
                @foreach([
                    ['password_actual', 'Contraseña actual', 'current-password'],
                    ['password', 'Nueva contraseña', 'new-password'],
                    ['password_confirmation', 'Repetir nueva contraseña', 'new-password'],
                ] as [$campo, $etiqueta, $autocompletar])
                    <div class="mb-3">
                        <label class="form-label" for="profile-{{ $campo }}">{{ $etiqueta }}</label>
                        <div class="profile-password-field">
                            <input id="profile-{{ $campo }}" name="{{ $campo }}" type="password" autocomplete="{{ $autocompletar }}" class="form-control @error($campo) is-invalid @enderror" @if($campo !== 'password_actual') minlength="8" @endif>
                            <button class="profile-password-toggle" type="button" data-password-target="profile-{{ $campo }}" aria-controls="profile-{{ $campo }}" aria-label="Mostrar {{ mb_strtolower($etiqueta) }}" aria-pressed="false" hidden><i class="fas fa-eye-slash" aria-hidden="true"></i></button>
                        </div>
                        @error($campo)<div class="text-danger small">{{ $message }}</div>@enderror
                    </div>
                @endforeach
            </details>
            <div class="profile-actions">
                <a href="{{ route('perfil.edit') }}" class="btn btn-outline-brown">Cancelar</a>
                <button type="submit" class="btn profile-primary">Guardar cambios</button>
            </div>
        </form>
    @endif
</section>
<script>
    document.querySelectorAll('[data-password-target]').forEach(function (button) {
        const field = document.getElementById(button.dataset.passwordTarget);
        const hiddenLabel = button.getAttribute('aria-label');
        button.hidden = false;
        button.addEventListener('click', function () {
            const visible = field.type === 'password';
            field.type = visible ? 'text' : 'password';
            button.setAttribute('aria-pressed', String(visible));
            button.setAttribute('aria-label', visible ? hiddenLabel.replace('Mostrar', 'Ocultar') : hiddenLabel);
            button.querySelector('i').className = visible ? 'fas fa-eye' : 'fas fa-eye-slash';
        });
    });
</script>
@endsection
