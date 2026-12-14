{{-- Baja lógica de una cuenta. Espera: $usuario.
     Solo se incluye cuando quien mira tiene permiso; el controlador igual lo
     vuelve a verificar. Comparte el modal de confirmación con bloquear y
     desbloquear: el texto lo arma admin-ui.js según data-user-action. --}}
<button type="button" class="btn btn-sm users-action btn-danger"
    data-bs-toggle="modal" data-bs-target="#modal-accion-usuario"
    data-user-action="eliminar"
    data-user-name="{{ $usuario->name }}"
    data-user-email="{{ $usuario->email }}"
    data-user-role="{{ $usuario->etiquetaRol() }}"
    data-action-url="{{ route('usuarios.destroy', $usuario) }}"
    title="Eliminar a {{ $usuario->name }}"
    aria-label="Eliminar a {{ $usuario->name }}">
    <i class="fas fa-trash" aria-hidden="true"></i>
</button>
