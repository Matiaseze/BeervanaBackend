<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Comprobante de una venta consumada. Existe solo si el pedido se pagó: no hay
 * facturas "impagas".
 */
class Factura extends Model
{
    use HasFactory;

    protected $fillable = ['pedido_id', 'user_id', 'cobrado_por', 'medio_pago', 'fecha', 'precio_total'];

    protected $casts = [
        'fecha' => 'date',
    ];

    public function pedido()
    {
        return $this->belongsTo(Pedido::class);
    }

    // withTrashed: un comprobante tiene que poder decir a nombre de quién se
    // hizo aunque después se haya dado de baja la cuenta. Sin esto la relación
    // devuelve null y la tabla del panel se cae al pedir ->name.
    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    /** Quien registró el cobro. Null en las facturas anteriores al cambio. */
    public function cobrador()
    {
        return $this->belongsTo(User::class, 'cobrado_por')->withTrashed();
    }
}
