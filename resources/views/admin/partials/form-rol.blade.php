{{-- Selector de rol para una cuenta de personal. Espera: $usuario.
     Solo se incluye cuando quien mira tiene permiso para cambiarlo.

     Las opciones ($opcionesRol) son las que quien mira puede repartir, no
     ROLES_PERSONAL entero: un administrador común no nombra administradores,
     así que para él la lista se queda en "empleado".

     "cliente" no está en ninguno de los dos casos porque degradar a alguien a
     cliente lo sacaría de este listado sin poder volver (los clientes no se
     promueven). Para dar de baja a alguien del personal están bloquear y
     eliminar, que dicen lo que hacen. --}}
<form method="POST" action="{{ route('usuarios.rol', $usuario) }}" class="d-flex gap-1" data-confirm-title="Cambiar rol"
    data-confirm-message="¿Cambiar el rol de {{ $usuario->name }}?"
    data-confirm-button="Guardar cambio">
    @csrf
    @method('PATCH')

    <select name="rol" class="form-select form-select-sm" aria-label="Rol de {{ $usuario->name }}">
        @foreach ($opcionesRol as $rol)
            <option value="{{ $rol }}" @selected($rol === $usuario->rol)>{{ \App\Models\User::nombreDeRol($rol) }}</option>
        @endforeach
    </select>

    <button type="submit" class="btn btn-sm btn-outline-dark text-nowrap">
        Guardar
    </button>
</form>
