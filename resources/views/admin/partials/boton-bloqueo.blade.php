@php $desbloquear = $usuario->estaBloqueado(); @endphp
<button type="button"
    class="btn btn-sm users-action {{ $desbloquear ? 'btn-outline-success' : 'btn-outline-danger' }}"
    data-bs-toggle="modal" data-bs-target="#modal-accion-usuario"
    data-user-action="{{ $desbloquear ? 'desbloquear' : 'bloquear' }}"
    data-user-name="{{ $usuario->name }}"
    data-user-email="{{ $usuario->email }}" data-user-role="{{ ['admin' => 'Administrador', 'empleado' => 'Empleado', 'cliente' => 'Cliente'][$usuario->rol] ?? $usuario->rol }}"
    data-action-url="{{ route($desbloquear ? 'usuarios.desbloquear' : 'usuarios.bloquear', $usuario) }}"
    title="{{ $desbloquear ? 'Desbloquear' : 'Bloquear' }} a {{ $usuario->name }}"
    aria-label="{{ $desbloquear ? 'Desbloquear' : 'Bloquear' }} a {{ $usuario->name }}">
    <i class="fas {{ $desbloquear ? 'fa-lock-open' : 'fa-ban' }}" aria-hidden="true"></i>
</button>
