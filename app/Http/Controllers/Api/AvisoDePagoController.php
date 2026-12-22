<?php

namespace App\Http\Controllers\Api;

use App\Models\Cerveza;
use App\Services\EnviarPush;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AvisoDePagoController extends Controller
{
    private function preferencias(int $user): array
    {
        $p = DB::table('preferencias_campana')->where('user_id', $user)->first();
        return ['pedidos' => (bool) ($p->pedidos ?? true), 'pagos' => (bool) ($p->pagos ?? true),
            'toast_cervezas' => (bool) ($p->internas_confirmadas ?? false) && $p->toast_cervezas,
            'toast_promociones' => (bool) ($p->internas_confirmadas ?? false) && $p->toast_promociones];
    }

    private function novedades($ahora, array $categorias): array
    {
        $lista = [];
        $ayer = $ahora->copy()->subDay();
        if ($categorias['promociones']) {
            $ofertas = DB::table('promociones')->where('habilitada', true)
                ->where('desde', '<=', $ahora)->where('hasta', '>', $ahora)
                ->whereIn('id', Cerveza::disponibles()->select('promocion_id')->whereNotNull('promocion_id'))
                ->orderByDesc('desde')->orderByDesc('id')
                ->get(['id','periodo','nombre','porcentaje','desde','hasta','renovada_en','created_at']);
            foreach ($ofertas as $p) {
                $inicio = \Illuminate\Support\Carbon::parse(max($p->desde, $p->renovada_en ?? $p->created_at ?? $p->desde));
                $lista[] = ['tipo' => 'promociones', 'id' => $p->id, 'clave' => EnviarPush::clavePromocion($p),
                    'periodo' => (int) $p->periodo,
                    'texto' => "$p->nombre · $p->porcentaje% OFF", 'reciente' => $inicio->gt($ayer),
                    'hasta' => \Illuminate\Support\Carbon::parse($p->hasta)->timestamp];
            }
        }
        if ($categorias['cervezas']) {
            $productos = Cerveza::disponibles()->select('id','nombre','created_at')
                ->where('created_at', '>', $ahora->copy()->subHours(48))
                ->where('created_at', '<=', $ahora)->latest()->orderByDesc('id')->get();
            foreach ($productos as $c) {
                $lista[] = ['tipo' => 'cervezas', 'id' => $c->id, 'clave' => "cerveza:$c->id",
                    'texto' => $c->nombre, 'reciente' => $c->created_at->gt($ayer),
                    'hasta' => $c->created_at->copy()->addHours(48)->timestamp];
            }
        }
        return $lista;
    }

    public function guardar(Request $request)
    {
        $datos = $request->validate(['pedidos' => 'required|boolean', 'pagos' => 'required|boolean',
            'toast_cervezas' => 'sometimes|boolean', 'toast_promociones' => 'sometimes|boolean']);
        if (isset($datos['toast_cervezas'], $datos['toast_promociones'])) {
            $datos['internas_confirmadas'] = true;
        }
        DB::table('preferencias_campana')->upsert(
            [['user_id' => $request->user()->id] + $datos], ['user_id'], array_keys($datos)
        );
        return response()->noContent();
    }

    private function categorias(int $user, array $prefs): array
    {
        $push = DB::table('push_suscripciones')->where('user_id', $user)->get(['cervezas','promociones']);
        $categorias = [];
        foreach (['cervezas','promociones'] as $tipo) {
            $categorias[$tipo] = $prefs['toast_'.$tipo] || $push->contains(fn ($s) => (bool) $s->{$tipo});
        }
        return $categorias;
    }

    public function registrarNovedades(Request $request)
    {
        $datos = $request->validate([
            'accion' => 'required|in:ver,toast',
            'claves' => 'required|array|min:1|max:100',
            'claves.*' => 'required|string|max:64|distinct',
        ]);
        $user = $request->user()->id;
        $toast = $datos['accion'] === 'toast';
        $prefs = $this->preferencias($user);
        $catalogo = $this->novedades(now(), $this->categorias($user, $prefs));
        $filas = [];
        foreach ($catalogo as $a) {
            if (!in_array($a['clave'], $datos['claves'], true)) continue;
            if ($toast && (!$a['reciente'] || !$prefs['toast_'.$a['tipo']])) continue;
            $filas[] = ['user_id' => $user, 'clave' => $a['clave']];
        }
        if (!$toast) {
            if ($filas) {
                $vistas = array_map(fn ($f) => $f + ['vista_en' => now()], $filas);
                DB::table('estado_novedades')->upsert($vistas, ['user_id','clave'], ['vista_en']);
            }
            return response()->noContent();
        }
        abort_unless(count($datos['claves']) === 1, 422);
        $mostrar = $filas && DB::transaction(function () use ($user, $filas) {
            // El emisor push toma este mismo bloqueo antes de contactar al proveedor.
            DB::table('push_suscripciones')->where('user_id', $user)->orderBy('id')->lockForUpdate()->get(['id']);
            DB::table('estado_novedades')->insertOrIgnore($filas[0]);
            return DB::table('estado_novedades')->where($filas[0])->whereNull('push_en')
                ->whereNull('toast_en')->update(['toast_en' => now()]) === 1;
        }, 3);
        return response()->json(['mostrar' => $mostrar])->header('Cache-Control', 'private, no-store');
    }

    public function index(Request $request)
    {
        $user = $request->user()->id;
        $prefs = $this->preferencias($user);
        $categorias = $this->categorias($user, $prefs);
        $panel = $request->boolean('panel');
        $lista = ($panel || $request->boolean('catalogo')) ? $this->novedades(now(), $categorias) : [];
        if ($lista) {
            $estados = DB::table('estado_novedades')->where('user_id', $user)
                ->whereIn('clave', array_column($lista, 'clave'))->get()->keyBy('clave');
            foreach ($lista as $i => $a) {
                $estado = $estados->get($a['clave']);
                $lista[$i]['vista'] = isset($estado->vista_en);
                $lista[$i]['avisada'] = isset($estado->toast_en) || isset($estado->push_en);
            }
        }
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
            'comerciales' => $categorias, 'panel' => $panel,
            'novedades' => $lista,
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
