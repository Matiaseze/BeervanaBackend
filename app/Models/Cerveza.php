<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Cerveza extends Model
{

    private const SQL_RESERVADO = "(
        select coalesce(sum(pi.cantidad), 0)
        from pedido_items pi
        join pedidos p on p.id = pi.pedido_id
        where pi.cerveza_id = cervezas.id
          and p.estado in ('pendiente', 'confirmado')
          and p.expira_en > now()
    )";

    protected $fillable = ['nombre', 'precio', 'marca_id', 'graduacion', 'tipo_envase', 'estilo_id', 'ibu', 'capacidad', 'imagen', 'image_public_id', 'stock', 'descripcion', 'destacado', 'orden_destacado', 'precio_oferta', 'oferta_desde', 'oferta_hasta'];

    protected $casts = [
        'destacado' => 'boolean',
        'oferta_desde' => 'datetime',
        'oferta_hasta' => 'datetime',
    ];

    protected $appends = ['precio_final', 'oferta_activa', 'descuento_porcentaje'];

    public function ofertaActiva(): bool
    {
        $ahora = now();
        return $this->precio_oferta !== null
            && (float) $this->precio_oferta > 0
            && (float) $this->precio_oferta < (float) $this->precio
            && $this->oferta_desde !== null && $this->oferta_hasta !== null
            && $this->oferta_desde->lte($ahora) && $this->oferta_hasta->gt($ahora);
    }

    public function precioVigente(): float
    {
        return round((float) ($this->ofertaActiva() ? $this->precio_oferta : $this->precio), 2);
    }

    public function getPrecioFinalAttribute(): float
    {
        return $this->precioVigente();
    }

    public function getOfertaActivaAttribute(): bool
    {
        return $this->ofertaActiva();
    }

    public function getDescuentoPorcentajeAttribute(): int
    {
        return $this->ofertaActiva()
            ? (int) floor((1 - $this->precioVigente() / (float) $this->precio) * 100 + 0.000001)
            : 0;
    }

    public function scopeEnOferta(Builder $query): Builder
    {
        return $query->whereNotNull('precio_oferta')->where('precio_oferta', '>', 0)
            ->whereColumn('precio_oferta', '<', 'precio')
            ->where('oferta_desde', '<=', now())->where('oferta_hasta', '>', now());
    }

    public function marca()
    {
        return $this->belongsTo(Marca::class);
    }

    public function estilo()
    {
        return $this->belongsTo(Estilo::class);
    }

    /**
     * Agrega `reservado` y `disponible` a la consulta.
     *
     *   stock      -> unidades físicas; solo baja cuando un pedido se paga
     *   reservado  -> comprometidas por pedidos pendientes SIN vencer
     *   disponible -> lo que se puede pedir ahora = stock - reservado
     *
     * La condición de vencimiento va en la subconsulta a propósito: un pedido
     * pendiente que ya venció deja de descontar solo, sin que tenga que correr
     * ninguna tarea programada. En Vercel no hay dónde correr una.
     */
    public function scopeConDisponibilidad(Builder $query): Builder
    {
        return $query
            ->select('cervezas.*')
            ->selectRaw(self::SQL_RESERVADO.' as reservado')
            ->selectRaw('cervezas.stock - '.self::SQL_RESERVADO.' as disponible');
    }

    /** Solo las que tienen al menos una unidad libre para pedir. */
    public function scopeDisponibles(Builder $query): Builder
    {
        return $query->conDisponibilidad()
            ->whereRaw('cervezas.stock > '.self::SQL_RESERVADO);
    }

    /** Unidades comprometidas por pedidos pendientes vigentes. */
    public function reservado(): int
    {
        return (int) PedidoItem::query()
            ->join('pedidos', 'pedidos.id', '=', 'pedido_items.pedido_id')
            ->where('pedido_items.cerveza_id', $this->id)
            // Los confirmados también reservan: el cliente avisó que viene a
            // pagarlos, pero las unidades ya estaban apartadas desde antes.
            ->whereIn('pedidos.estado', Pedido::ESTADOS_ACTIVOS)
            ->where('pedidos.expira_en', '>', now())
            ->sum('pedido_items.cantidad');
    }

    /** Unidades que se pueden pedir ahora mismo. */
    public function disponible(): int
    {
        return (int) $this->stock - $this->reservado();
    }
}
