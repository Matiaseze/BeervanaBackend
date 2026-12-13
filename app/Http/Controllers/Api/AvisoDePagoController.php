<?php

namespace App\Http\Controllers\Api;

use App\Models\Cerveza;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AvisoDePagoController extends Controller
{
    private function preferencias(int $user): array
    {
        $p = DB::table('preferencias_campana')->where('user_id', $user)->first();
        return ['pedidos' => (bool) ($p->pedidos ?? true), 'pagos' => (bool) ($p->pagos ?? true),
            'toast_cervezas' => (bool) ($p->toast_cervezas ?? true),
            'toast_promociones' => (bool) ($p->toast_promociones ?? true)];
    }

    private function novedades($ahora): array
    {
        $desde = $ahora->copy()->subHours(24);
        $lista = [];
        $ofertas = DB::table('promociones')->where('habilitada', true)
            ->whereBetween('desde', [$desde, $ahora])->where('hasta', '>', $ahora)
            ->whereIn('id', Cerveza::disponibles()->select('promocion_id')->whereNotNull('promocion_id'))
            ->orderByDesc('desde')->limit(15)->get();
        foreach ($ofertas as $p) {
            $inicio = \Illuminate\Support\Carbon::parse($p->desde);
            $lista[] = ['tipo' => 'promociones', 'id' => $p->id,
                'texto' => "$p->nombre · $p->porcentaje% OFF",
                'hasta' => min($inicio->addHours(24)->timestamp, \Illuminate\Support\Carbon::parse($p->hasta)->timestamp)];
        }
        $productos = Cerveza::disponibles()->select('id','nombre','created_at')
            ->whereBetween('created_at', [$desde, $ahora])->latest()->limit(15)->get();
        foreach ($productos as $c) {
            $lista[] = ['tipo' => 'cervezas', 'id' => $c->id, 'texto' => $c->nombre,
                'hasta' => $c->created_at->copy()->addHours(24)->timestamp];
        }
        return $lista;
    }

    public function guardar(Request $request)
    {
        $datos = $request->validate(['pedidos' => 'required|boolean', 'pagos' => 'required|boolean',
            'toast_cervezas' => 'sometimes|boolean', 'toast_promociones' => 'sometimes|boolean']);
        DB::table('preferencias_campana')->upsert(
            [['user_id' => $request->user()->id] + $datos], ['user_id'], array_keys($datos)
        );
        return response()->noContent();
    }

    public function index(Request $request)
    {
        $user = $request->user()->id;
        $prefs = $this->preferencias($user);
        $query = null;
        foreach (['pedidos' => 'avisos_de_pedido', 'pagos' => 'avisos_de_pago'] as $tipo => $tabla) {
            if (!$prefs[$tipo]) continue;
            $factura = $tipo === 'pagos' ? 'a.factura_id' : 'NULL';
            $parte = DB::table("$tabla as a")->join('pedidos as p', 'p.id', '=', 'a.pedido_id')
                ->where('a.user_id', $user)->where('p.user_id', $user)
                ->selectRaw("a.id, a.created_at, a.leido_en, p.codigo, $factura as factura_id, '$tipo' as tipo");
            $query = $query ? $query->unionAll($parte) : $parte;
        }
        $avisos = [];
        $total = 0;
        if ($query) {
            $base = DB::query()->fromSub($query, 'historial');
            $total = (clone $base)->whereNull('leido_en')->count();
            $avisos = $base->orderByRaw('CASE WHEN leido_en IS NULL THEN 0 ELSE 1 END')
                ->orderByDesc('created_at')->orderByDesc('id')->orderBy('tipo')->limit(20)->get();
        }
        $ahora = now();
        foreach ($avisos as $aviso) {
            $aviso->reciente = \Illuminate\Support\Carbon::parse($aviso->created_at)->gte($ahora->copy()->subHours(24));
        }
        return response()->json(['cuenta' => $user, 'ahora' => $ahora->timestamp,
            'novedades' => $request->boolean('catalogo') ? $this->novedades($ahora) : [],
            'avisos' => $avisos, 'sin_leer' => $total, 'preferencias' => $prefs])
            ->header('Cache-Control', 'private, no-store');
    }

    public function visto(Request $request)
    {
        $datos = $request->validate([
            'tipo' => 'required|in:pedidos,pagos',
            'codigo' => 'required_if:tipo,pedidos|string|max:12',
            'factura_id' => 'required_if:tipo,pagos|integer|min:1',
        ]);
        $user = $request->user()->id;
        if ($datos['tipo'] === 'pedidos') {
            $avisos = DB::table('avisos_de_pedido')->whereIn('pedido_id',
                DB::table('pedidos')->select('id')->where('user_id', $user)->where('codigo', $datos['codigo']));
        } else {
            $avisos = DB::table('avisos_de_pago')->where('factura_id', $datos['factura_id']);
        }
        $avisos->where('user_id', $user)->whereNull('leido_en')->update(['leido_en' => now()]);
        return response()->noContent();
    }

    public function leer(Request $request, int $id)
    {
        $datos = $request->validate(['tipo' => 'sometimes|in:pedidos,pagos']);
        $tabla = ($datos['tipo'] ?? 'pagos') === 'pedidos' ? 'avisos_de_pedido' : 'avisos_de_pago';
        DB::table($tabla)->where('user_id', $request->user()->id)->where('id', $id)
            ->whereNull('leido_en')->update(['leido_en' => now()]);
        return response()->noContent();
    }
}
