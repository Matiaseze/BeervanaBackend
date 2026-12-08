<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Valores que el administrador cambia desde el panel sin tocar el código.
 *
 * La tabla es clave/valor y el valor se guarda como texto: agregar una opción
 * nueva no necesita ni una columna ni una migración, y cada getter convierte
 * lo que leyó al tipo que corresponde.
 */
class Configuracion extends Model
{
    protected $table = 'configuraciones';

    /** La clave ya identifica la fila: un id autoincremental no agrega nada. */
    protected $primaryKey = 'clave';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['clave', 'valor'];

    public const CLAVE_COSTO_ENVIO = 'costo_envio';

    /**
     * Cuánto se cobra por entregar a domicilio.
     *
     * Si todavía no se guardó nada vale el default de Pedido, así un ambiente
     * recién migrado cobra exactamente lo mismo que antes de existir la tabla.
     */
    public static function costoEnvio(): float
    {
        return (float) (self::find(self::CLAVE_COSTO_ENVIO)?->valor ?? Pedido::COSTO_ENVIO);
    }

    public static function guardarCostoEnvio(float $monto): void
    {
        // Con dos decimales fijos para que lo guardado coincida con la columna
        // decimal(10,2) donde después se copia el monto del pedido.
        self::updateOrCreate(
            ['clave' => self::CLAVE_COSTO_ENVIO],
            ['valor' => number_format($monto, 2, '.', '')],
        );
    }
}
