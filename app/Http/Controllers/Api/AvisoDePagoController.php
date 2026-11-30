<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AvisoDePagoController extends Controller
{
    public function index(Request $request)
    {
        $avisos = DB::table('avisos_de_pago')->where('avisos_de_pago.user_id', $request->user()->id);

        return response()->json([
            'avisos' => (clone $avisos)
                ->join('pedidos', 'pedidos.id', '=', 'avisos_de_pago.pedido_id')
                ->orderByRaw('CASE WHEN leido_en IS NULL THEN 0 ELSE 1 END')
                ->orderByDesc('avisos_de_pago.id')
                ->limit(20)
                ->get(['avisos_de_pago.id', 'factura_id', 'leido_en', 'pedidos.codigo']),
            'sin_leer' => $avisos->whereNull('leido_en')->count(),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function leer(Request $request, int $id)
    {
        DB::table('avisos_de_pago')
            ->where('user_id', $request->user()->id)
            ->where('id', $id)
            ->whereNull('leido_en')
            ->update(['leido_en' => now()]);

        return response()->noContent();
    }
}
