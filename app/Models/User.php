<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasApiTokens;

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
        // bloqueado_en NO va acá a propósito: se escribe con forceFill desde
        // bloquear()/desbloquear(), que son las dos únicas puertas. Fuera del
        // fillable, ningún update() masivo puede desbloquear a alguien por
        // arrastrar un campo de más en el request.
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

        return null;
    }

    public function puedeEliminarA(self $otro): bool
    {
        return $this->motivoNoPuedeEliminar($otro) === null;
    }

    /** Borrado real de la fila: la operación más restringida del panel. */
    public function motivoNoPuedeEliminar(self $otro): ?string
    {
        if ($this->id === $otro->id) {
            return 'No podés eliminar tu propia cuenta.';
        }

        if (! $this->esSuperAdmin()) {
            return 'Solo el super administrador puede eliminar cuentas.';
        }

        if ($otro->esAdmin()) {
            return 'A un administrador no se lo elimina. Degradalo a empleado primero.';
        }

        if ($otro->esCliente()) {
            return 'Los clientes no se eliminan porque tienen compras asociadas. Bloqueá la cuenta.';
        }

        if ($otro->cobros()->exists()) {
            return 'Tiene cobros registrados y las facturas guardan quién atendió. Bloqueá la cuenta en vez de eliminarla.';
        }

        if ($otro->pedidos()->exists()) {
            return 'Tiene pedidos asociados. Bloqueá la cuenta en vez de eliminarla.';
        }

        return null;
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
