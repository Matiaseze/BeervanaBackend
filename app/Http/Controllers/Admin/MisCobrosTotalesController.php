<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Factura;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/**
 * Cobros registrados por quien está usando el sistema.
 *
 * Un empleado ve solo los suyos: es su arqueo de caja. Un admin puede ver los
 * de cualquiera pasando ?cobrador=, porque necesita el control del negocio.
 */
class MisCobrosTotalesController extends Controller
{
    public function index(Request $request)
    {
        $usuario = $request->user();

        // Un empleado no elige: siempre son los propios
        $cobradorId = $usuario->esAdmin()
            ? ($request->integer('cobrador') ?: $usuario->id)
            : $usuario->id;

        $fechas = $request->validate([
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $zona = 'America/Argentina/Buenos_Aires';
        $hoy = CarbonImmutable::today($zona);
        $desde = CarbonImmutable::parse($fechas['desde'] ?? $hoy->toDateString(), $zona)->startOfDay();
        $hasta = CarbonImmutable::parse($fechas['hasta'] ?? $hoy->toDateString(), $zona)->startOfDay();

        $facturas = Factura::with('pedido.items.cerveza', 'user')
            ->where('cobrado_por', $cobradorId)
            ->where('created_at', '>=', $desde->utc())
            ->where('created_at', '<', $hasta->addDay()->utc())
            ->orderByDesc('id')
            ->get();

        return view('admin.mis-cobros', [
            'facturas' => $facturas,
            'total' => $facturas->sum('precio_total'),
            'desde' => $desde,
            'hasta' => $hasta,
            'cobradorId' => $cobradorId,
            'esAdmin' => $usuario->esAdmin(),
            // Para que el admin pueda mirar la caja de cada empleado
            'personal' => $usuario->esAdmin()
                ? User::whereIn('rol', [User::ROL_EMPLEADO, User::ROL_ADMIN])->orderBy('name')->get()
                : collect(),
        ]);
    }
}
