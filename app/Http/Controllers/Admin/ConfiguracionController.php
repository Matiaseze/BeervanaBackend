<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Configuracion;
use Illuminate\Http\Request;

/**
 * El costo del envío, editable desde el panel.
 *
 * Va en Admin y no en el grupo 'personal' porque cambiar un precio no es algo
 * que haga quien atiende el mostrador.
 */
class ConfiguracionController extends Controller
{
    public function edit()
    {
        return view('admin.envio', ['costoEnvio' => Configuracion::costoEnvio()]);
    }

    public function update(Request $request)
    {
        // El máximo lo impone la columna decimal(10,2) de pedidos.envio, que
        // además tiene que dejar lugar al precio de los productos.
        $datos = $request->validate([
            'costo_envio' => 'required|numeric|min:0|max:999999.99',
        ], [
            // En castellano y no vía lang/es porque la app corre con locale
            // 'en' y cambiarlo traduciría la validación de todo el panel.
            'costo_envio.required' => 'Tenés que ingresar un monto.',
            'costo_envio.numeric' => 'El monto tiene que ser un número.',
            'costo_envio.min' => 'El monto no puede ser negativo.',
            'costo_envio.max' => 'El monto es demasiado alto.',
        ]);

        Configuracion::guardarCostoEnvio(round((float) $datos['costo_envio'], 2));

        return redirect()->route('admin.envio.edit')
            ->with('exito', 'El costo de envío quedó actualizado.');
    }
}
