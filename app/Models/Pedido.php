<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;


class Pedido extends Model
{
    /** Pago online iniciado o reserva anterior al checkout con medio de pago. */
    public const PENDIENTE = 'pendiente';

    /** El cliente confirmo que va a pagar en el local y tiene su comprobante. */
    public const CONFIRMADO = 'confirmado';

    public const PAGADO = 'pagado';
    public const CANCELADO = 'cancelado';
    public const VENCIDO = 'vencido';

    public const ESTADOS = [
        self::PENDIENTE, self::CONFIRMADO, self::PAGADO, self::CANCELADO, self::VENCIDO,
    ];

    /** Estados que reservan stock y se pueden cobrar. */
    public const ESTADOS_ACTIVOS = [self::PENDIENTE, self::CONFIRMADO];

    /** Cuánto vale la reserva de un pedido sin pagar. */
    public const HORAS_VENCIMIENTO = 72;

    public const ENTREGA_ENVIO = 'envio';
    public const ENTREGA_RETIRO = 'retiro';
    public const METODOS_ENTREGA = [self::ENTREGA_ENVIO, self::ENTREGA_RETIRO];

    /**
     * Costo del envío a domicilio cuando todavía no se configuró ninguno.
     *
     * El valor que se cobra lo guarda Configuracion y lo edita el
     * administrador desde el panel; esta constante es su default. Sigue
     * habiendo una sola fuente de verdad: el frontend consulta el valor
     * vigente por GET /my_api/costo-envio en vez de tener su propia copia.
     */
    public const COSTO_ENVIO = 200.00;

    /**
     * Alfabeto del código de mostrador: sin 0/O ni 1/I/L, que se confunden al
     * dictarlos por teléfono o al tipearlos desde el papel.
     */
    private const ALFABETO_CODIGO = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    protected $fillable = [
        'codigo', 'user_id', 'estado', 'metodo_entrega', 'envio', 'precio_total', 'expira_en',
    ];

    protected $casts = [
        'expira_en' => 'datetime',
    ];

    public function items()
    {
        return $this->hasMany(PedidoItem::class);
    }

    public function pagos()
    {
        return $this->hasMany(Pago::class);
    }

    /** Excluye las reservas antiguas que siguen pendientes sin un medio elegido. */
    public function scopeConMedioElegido(Builder $query): Builder
    {
        return $query->where(function (Builder $query) {
            $query->where('estado', '<>', self::PENDIENTE)
                ->orWhereHas('pagos', fn (Builder $pagos) => $pagos->where('origen', Pago::ORIGEN_TIENDA));
        });
    }

    public function factura()
    {
        return $this->hasOne(Factura::class);
    }

    // withTrashed: un comprobante tiene que poder decir a nombre de quién se
    // hizo aunque después se haya dado de baja la cuenta. Sin esto la relación
    // devuelve null y la tabla del panel se cae al pedir ->name.
    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    /**
     * Código único que el cliente lleva impreso y el cajero usa para encontrar
     * el pedido.
     */
    public static function generarCodigo(): string
    {
        do {
            $sufijo = '';
            for ($i = 0; $i < 6; $i++) {
                $sufijo .= self::ALFABETO_CODIGO[random_int(0, strlen(self::ALFABETO_CODIGO) - 1)];
            }
            $codigo = 'BV-'.$sufijo;
        } while (self::where('codigo', $codigo)->exists());

        return $codigo;
    }

    /** Cuánto se cobra de envío según el método elegido. */
    public static function costoEnvioPara(string $metodoEntrega): float
    {
        return $metodoEntrega === self::ENTREGA_RETIRO ? 0.0 : Configuracion::costoEnvio();
    }

    /**
     * Pedidos que están reservando stock ahora mismo: pendientes y sin vencer.
     */
    public function scopeReservando(Builder $query): Builder
    {
        return $query->whereIn('estado', self::ESTADOS_ACTIVOS)
            ->where('expira_en', '>', now());
    }

    /** Pendiente pero con la fecha vencida: ya no reserva, falta marcarlo. */
    public function scopeVencidos(Builder $query): Builder
    {
        return $query->whereIn('estado', self::ESTADOS_ACTIVOS)
            ->where('expira_en', '<=', now());
    }

    public function estaVencido(): bool
    {
        return in_array($this->estado, self::ESTADOS_ACTIVOS, true)
            && $this->expira_en !== null
            && $this->expira_en->isPast();
    }

    /** Si todavía se puede pagar o cancelar. */
    public function estaVigente(): bool
    {
        return in_array($this->estado, self::ESTADOS_ACTIVOS, true) && ! $this->estaVencido();
    }

    /** Minutos que le quedan al cliente antes de perder la reserva. */
    public function minutosRestantes(): int
    {
        if (! $this->estaVigente()) {
            return 0;
        }

        return max(0, (int) now()->diffInMinutes($this->expira_en, false));
    }
}
