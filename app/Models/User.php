<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasApiTokens, SoftDeletes;

    /** Compra. Se da de alta solo, desde el registro del frontend. */
    public const ROL_CLIENTE = 'cliente';

    /** Atiende y cobra en el mostrador, pero no administra el catálogo. */
    public const ROL_EMPLEADO = 'empleado';

    /** Todo lo anterior más el panel de administración. */
    public const ROL_ADMIN = 'admin';

    public const ROLES = [self::ROL_CLIENTE, self::ROL_EMPLEADO, self::ROL_ADMIN];

    /** Los únicos roles que se reparten desde el panel: un cliente no se promueve. */
    public const ROLES_PERSONAL = [self::ROL_EMPLEADO, self::ROL_ADMIN];

    protected $fillable = [
        'name',
        'email',
        'password',
        'rol',
        'super_admin',
        'google_id',
        // bloqueado_en queda afuera a propósito: se escribe con forceFill desde
        // bloquear() y desbloquear().
    ];

    // ── Relaciones ───────────────────────────────────────────────────────────

    /** Cobros que registró en el mostrador. */
    public function cobros()
    {
        return $this->hasMany(Factura::class, 'cobrado_por');
    }

    /** Pedidos que hizo como cliente. */
    public function pedidos()
    {
        return $this->hasMany(Pedido::class);
    }

    // ── Rol ──────────────────────────────────────────────────────────────────

    /** Puede usar el mostrador: cobrar y ver los pedidos de todos. */
    public function esPersonal(): bool
    {
        return in_array($this->rol, self::ROLES_PERSONAL, true);
    }

    /** Ademas del mostrador, administra catalogo y ve la facturacion. */
    public function esAdmin(): bool
    {
        return $this->rol === self::ROL_ADMIN;
    }

    public function esCliente(): bool
    {
        return $this->rol === self::ROL_CLIENTE;
    }

    /** Adónde mandar a esta persona cuando entra al panel. */
    public function paginaInicial(): string
    {
        if ($this->esAdmin()) {
            return route('admin.dashboard');
        }

        // El empleado no tiene dashboard: su pantalla de trabajo es el mostrador.
        return route('mostrador.index');
    }

    /** Su rol es inmutable: ningún administrador puede degradarlo. */
    public function esSuperAdmin(): bool
    {
        return (bool) $this->super_admin;
    }

    /**
     * Cómo se nombra este rol en el panel. El super admin se muestra aparte
     * porque en la tabla users figura como 'admin' y, si no, dos filas con
     * poderes muy distintos se leen igual.
     */
    public function etiquetaRol(): string
    {
        return $this->esSuperAdmin() ? 'Super-Administrador' : self::nombreDeRol($this->rol);
    }

    /**
     * El nombre de un rol suelto, sin una cuenta detrás. Lo usan los selectores
     * de alta y de cambio de rol, que ofrecen roles, no personas.
     */
    public static function nombreDeRol(string $rol): string
    {
        return match ($rol) {
            self::ROL_ADMIN => 'Administrador',
            self::ROL_EMPLEADO => 'Empleado',
            self::ROL_CLIENTE => 'Cliente',
            default => ucfirst($rol),
        };
    }

    // ── Bloqueo ──────────────────────────────────────────────────────────────

    public function estaBloqueado(): bool
    {
        return $this->bloqueado_en !== null;
    }

    /** Baja lógica: la cuenta queda, pero no puede volver a entrar. */
    public function bloquear(): void
    {
        $this->forceFill(['bloqueado_en' => now()])->save();
        $this->tokens()->delete();
    }

    public function desbloquear(): void
    {
        $this->forceFill(['bloqueado_en' => null])->save();
    }

    // ── Permisos ─────────────────────────────────────────────────────────────
    //
    // Cada permiso se define una sola vez, como el motivo por el que NO se
    // puede. El booleano se deriva de ahí.

    /**
     * Un administrador común no manda sobre otro administrador: bloquearlo,
     * eliminarlo o degradarlo queda para el super admin. Si pudiera degradarlo
     * a empleado tendría, de hecho, la forma de eliminarlo en dos pasos.
     */
    private function leQuedaGrande(self $otro): bool
    {
        return $otro->esAdmin() && ! $this->esSuperAdmin();
    }

    /** Roles que esta persona puede repartir desde el panel. */
    public function rolesQuePuedeAsignar(): array
    {
        return array_values(array_filter(
            self::ROLES_PERSONAL,
            fn (string $rol) => $this->motivoNoPuedeAsignarRol($rol) === null,
        ));
    }

    /**
     * Vale para el alta y para el cambio de rol: son las dos maneras de que
     * aparezca un administrador nuevo, así que la regla tiene que ser la misma
     * en las dos o una se vuelve la puerta de atrás de la otra.
     */
    public function motivoNoPuedeAsignarRol(string $rol): ?string
    {
        if ($rol === self::ROL_ADMIN && ! $this->esSuperAdmin()) {
            return 'Solo el super administrador puede nombrar administradores.';
        }

        return null;
    }

    public function puedeCambiarRolDe(self $otro): bool
    {
        return $this->motivoNoPuedeCambiarRol($otro) === null;
    }

    public function motivoNoPuedeCambiarRol(self $otro): ?string
    {
        if ($otro->esSuperAdmin()) {
            return 'El rol del super administrador es inmutable.';
        }

        if ($this->id === $otro->id) {
            return 'No podés cambiar tu propio rol.';
        }

        if (! $this->esAdmin()) {
            return 'Solo un administrador puede cambiar roles.';
        }

        if (! $otro->esPersonal()) {
            return 'Los clientes no cambian de rol. Para que alguien trabaje en el local hay que crearle una cuenta de personal.';
        }

        if ($this->leQuedaGrande($otro)) {
            return 'Solo el super administrador puede cambiar el rol de un administrador.';
        }

        return null;
    }

    public function puedeEditarA(self $otro): bool
    {
        return $this->motivoNoPuedeEditar($otro) === null;
    }

    public function motivoNoPuedeEditar(self $otro): ?string
    {
        if ($this->id === $otro->id) {
            return null; // Los datos propios se editan desde el perfil.
        }

        if (! $this->esAdmin()) {
            return 'Solo un administrador puede editar otras cuentas.';
        }

        if ($otro->esSuperAdmin()) {
            return 'Los datos del super administrador solo los cambia él mismo.';
        }

        return null;
    }

    public function puedeBloquearA(self $otro): bool
    {
        return $this->motivoNoPuedeBloquear($otro) === null;
    }

    public function motivoNoPuedeBloquear(self $otro): ?string
    {
        if ($otro->esSuperAdmin()) {
            return 'Al super administrador no se lo puede bloquear.';
        }

        if ($this->id === $otro->id) {
            return 'No podés bloquear tu propia cuenta.';
        }

        if (! $this->esAdmin()) {
            return 'Solo un administrador puede bloquear cuentas.';
        }

        if ($this->leQuedaGrande($otro)) {
            return 'Solo el super administrador puede bloquear a un administrador.';
        }

        return null;
    }

    public function puedeEliminarA(self $otro): bool
    {
        return $this->motivoNoPuedeEliminar($otro) === null;
    }

    /**
     * Baja lógica. Ya no hace falta exigir que la cuenta no tenga cobros ni
     * pedidos: la fila se conserva, así que las facturas siguen pudiendo decir
     * quién atendió. Lo único que cambia es que deja de aparecer en el panel.
     */
    public function motivoNoPuedeEliminar(self $otro): ?string
    {
        if ($this->id === $otro->id) {
            return 'No podés eliminar tu propia cuenta.';
        }

        if ($otro->esSuperAdmin()) {
            return 'Al super administrador no se lo puede eliminar.';
        }

        if (! $this->esAdmin()) {
            return 'Solo un administrador puede eliminar cuentas.';
        }

        // El super admin llega hasta acá y puede con cualquiera: personal y
        // clientes por igual.
        if ($this->esSuperAdmin()) {
            return null;
        }

        if ($otro->esAdmin()) {
            return 'Solo el super administrador puede eliminar a un administrador.';
        }

        if ($otro->esCliente()) {
            return 'Solo el super administrador puede eliminar clientes. Podés bloquear la cuenta.';
        }

        return null;
    }

    /**
     * Saca la cuenta de todos los listados y le corta las sesiones abiertas.
     * Lo segundo importa tanto como lo primero: sin esto la persona seguiría
     * operando con el token que ya tenía hasta que venciera.
     */
    public function eliminar(): void
    {
        $this->tokens()->delete();
        $this->delete();
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'super_admin' => 'boolean',
            'bloqueado_en' => 'datetime',
        ];
    }
}
