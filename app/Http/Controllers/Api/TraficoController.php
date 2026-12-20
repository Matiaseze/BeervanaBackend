<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TraficoController
{
    public function __invoke(Request $request)
    {
        $pagina = $request->input('pagina');
        if (!$request->boolean('consentimiento') ||
            !in_array($pagina, ['inicio', 'catalogo', 'ficha'], true)) {
            return response()->noContent(422);
        }

        $clave = ['dia' => now('America/Argentina/Buenos_Aires')->toDateString(), 'pagina' => $pagina];
        DB::transaction(function () use ($clave) {
            DB::table('trafico_diario')->insertOrIgnore($clave);
            DB::table('trafico_diario')->where($clave)->increment('vistas');
        });
        return response()->noContent();
    }
}
