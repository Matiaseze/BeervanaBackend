<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cerveza;
use Illuminate\Http\Request;

class CervezaController extends Controller
{
    public function index(Request $request)
    {
        $query = Cerveza::with('marca', 'estilo')->disponibles();

        if ($request->boolean('vigentes')) {
            $ahora = now();
            $ids = \Illuminate\Support\Facades\DB::table('promociones')->select('id')
                ->where('habilitada', true)->where('desde', '<=', $ahora)->where('hasta', '>', $ahora);
            return response()->json($query->whereIn('promocion_id', $ids)->enOferta()->orderBy('nombre')->get())
                ->header('Cache-Control', 'no-store');
        }

        // El enlace desde un aviso puede abrirse antes de que se renueve la caché general.
        if ($request->filled('promocion')) {
            $id = $request->validate(['promocion' => 'required|integer|min:1'])['promocion'];
            $promo = \Illuminate\Support\Facades\DB::table('promociones')->where('id', $id)
                ->where('habilitada', true)->where('desde', '<=', now())->where('hasta', '>', now())->first(['nombre']);
            $lista = $promo ? $query->where('promocion_id', $id)->enOferta()->orderBy('nombre')->get() : [];
            return response()->json(['nombre' => $promo?->nombre, 'productos' => $lista])
                ->header('Cache-Control', 'no-store');
        }

        if ($request->filled('marca_id')) {
            $query->where('marca_id', $request->marca_id);
        }

        if ($request->filled('estilo_id')) {
            $query->where('estilo_id', $request->estilo_id);
        }

        // El catálogo es público e igual para todos, así que lo puede servir el
        // borde de Vercel en vez de despertar la función y consultar a Neon. Con
        // s-maxage una respuesta vale 60 s, y durante 30 segundos más se entrega la
        // copia vieja mientras se revalida por detrás: el usuario nunca espera.
        return response()->json($query->orderBy('nombre')->get())
            ->header('Cache-Control', 'public, max-age=0, s-maxage=60, stale-while-revalidate=30');
    }

    public function show(string $id)
    {
        $cerveza = Cerveza::with('marca', 'estilo')
            ->conDisponibilidad()
            ->findOrFail($id);

        return response()->json($cerveza)->header('Cache-Control', 'no-store');
    }
}