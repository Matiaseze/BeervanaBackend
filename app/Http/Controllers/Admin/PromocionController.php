<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Cerveza;
use App\Models\Marca;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PromocionController extends Controller
{
    public function index(Request $request)
    {
        $ahora = now();
        $filtros = ['todas' => 'Todas', 'vigente' => 'Vigentes', 'programada' => 'Programadas',
            'vencida' => 'Vencidas', 'desactivada' => 'Desactivadas'];
        $filtro = $request->query('estado', 'todas');
        if (!is_string($filtro) || !isset($filtros[$filtro])) $filtro = 'todas';

        $estados = DB::table('promociones')->select('promociones.*')->selectRaw(
            "CASE WHEN NOT habilitada THEN 'desactivada' WHEN hasta <= ? THEN 'vencida'
             WHEN desde > ? THEN 'programada' ELSE 'vigente' END AS estado", [$ahora, $ahora]);
        $lista = DB::query()->fromSub($estados, 'listado');
        if ($filtro !== 'programada' && !(clone $lista)->where('estado', 'programada')->exists()) {
            unset($filtros['programada']);
        }
        if ($filtro !== 'todas') $lista->where('estado', $filtro);
        $lista->orderByRaw("CASE estado WHEN 'vigente' THEN 1 WHEN 'programada' THEN 2
            WHEN 'vencida' THEN 3 ELSE 4 END")->orderByDesc('id');

        $pagina = $lista->paginate(20)->appends(['estado' => $filtro]);
        $activas = $pagina->getCollection()->whereIn('estado', ['vigente', 'programada']);
        $productos = $this->productosPorPromocion($activas->pluck('id')->all());
        foreach ($pagina as $promo) {
            $guardados = collect(json_decode($promo->detalle_cervezas ?? '[]', true));
            $actuales = $productos->get($promo->id, collect());
            $promo->filas = $this->filasDetalle($guardados, $actuales, $promo->porcentaje);
        }

        return view('promociones.index', [
            'promociones' => $pagina,
            'filtros' => $filtros, 'filtro' => $filtro,
            'anteriores' => Cerveza::whereNull('promocion_id')->whereNotNull('precio_oferta')
                ->where('oferta_hasta', '>', now())->orderBy('nombre')->get(['id', 'nombre']),
        ]);
    }

    public function editar(?int $id = null)
    {
        $promocion = $id === null ? null : DB::table('promociones')->find($id);
        abort_if($id !== null && (!$promocion || !$promocion->habilitada), 404);

        return view('promociones.editar', [
            'promocion' => $promocion,
            'cervezas' => Cerveza::query()->orderBy('nombre')->get(['id', 'nombre', 'precio', 'marca_id', 'promocion_id']),
            'marcas' => Marca::query()->orderBy('nombre')->get(['id', 'nombre']),
            'seleccion' => $id === null ? [] : Cerveza::where('promocion_id', $id)->pluck('id')->all(),
        ]);
    }

    public function guardar(Request $request, ?int $id = null)
    {
        $datos = $request->validate([
            'nombre' => 'required|string|max:100',
            'porcentaje' => 'required|integer|min:1|max:99',
            'desde' => 'required|date_format:Y-m-d\TH:i',
            'hasta' => 'required|date_format:Y-m-d\TH:i|after:desde',
            'productos' => 'required|array|min:1',
            'productos.*' => 'required|integer|distinct|exists:cervezas,id',
        ]);
        $zona = 'America/Argentina/Buenos_Aires';
        $desde = CarbonImmutable::parse($datos['desde'], $zona)->setTimezone(config('app.timezone'));
        $hasta = CarbonImmutable::parse($datos['hasta'], $zona)->setTimezone(config('app.timezone'));
        if ($hasta->lte(now())) {
            throw ValidationException::withMessages(['hasta' => 'Elegí una fecha de fin futura.']);
        }

        DB::transaction(function () use ($id, $datos, $desde, $hasta) {
            if ($id !== null) {
                $actual = DB::table('promociones')->lockForUpdate()->find($id);
                abort_unless($actual && $actual->habilitada, 404);
            }
            $cervezas = Cerveza::query()->where(function ($query) use ($datos, $id) {
                $query->whereIn('id', $datos['productos']);
                if ($id !== null) {
                    $query->orWhere('promocion_id', $id);
                }
            })->orderBy('id')->lockForUpdate()->get();

            $seleccion = $cervezas->whereIn('id', $datos['productos']);
            if ($seleccion->count() !== count($datos['productos'])) {
                throw ValidationException::withMessages(['productos' => 'Una cerveza ya no está disponible.']);
            }
            foreach ($seleccion as $cerveza) {
                $ajena = $id === null || (int) $cerveza->promocion_id !== $id;
                if ($ajena && $cerveza->oferta_hasta?->isFuture()) {
                    throw ValidationException::withMessages(['productos' => "$cerveza->nombre ya tiene una oferta vigente o programada. Quitala de la selección o desactivá la otra promoción."]);
                }
                $precioFinal = Cerveza::calcularDescuento($cerveza->precio, $datos['porcentaje']);
                if ($precioFinal <= 0 || $precioFinal >= (float) $cerveza->precio) {
                    throw ValidationException::withMessages(['productos' => "El descuento no produce un precio válido para $cerveza->nombre."]);
                }
            }

            $marcas = Marca::whereIn('id', $seleccion->pluck('marca_id'))->pluck('nombre', 'id');
            $detalle = $seleccion->sortBy('nombre')->map(fn ($c) =>
                $this->filaPrecio($c, $marcas->get($c->marca_id), (int) $datos['porcentaje'])
            )->values();
            $campos = [
                'detalle_cervezas' => $detalle->toJson(),
                'nombre' => $datos['nombre'], 'porcentaje' => $datos['porcentaje'],
                'desde' => $desde, 'hasta' => $hasta, 'updated_at' => now(),
            ];
            if ($id === null) {
                $id = DB::table('promociones')->insertGetId($campos + ['created_at' => now()]);
            } else {
                if (now()->gte($actual->hasta)) {
                    $campos['periodo'] = $actual->periodo + 1;
                    $campos['avisada_en'] = null;
                    $campos['renovada_en'] = now();
                }
                DB::table('promociones')->where('id', $id)->update($campos);
                $this->liberar($id);
            }

            Cerveza::whereIn('id', $datos['productos'])->update([
                'promocion_id' => $id, 'oferta_porcentaje' => $datos['porcentaje'],
                'precio_oferta' => null, 'oferta_desde' => $desde, 'oferta_hasta' => $hasta,
            ]);
        }, 3);

        return redirect()->route('promociones.index')->with('success', 'Promoción guardada.');
    }

    public function desactivar(int $id)
    {
        DB::transaction(function () use ($id) {
            $promo = DB::table('promociones')->lockForUpdate()->find($id);
            abort_unless($promo, 404);
            if (!$promo->habilitada || now()->gte($promo->hasta)) {
                throw ValidationException::withMessages(['estado' => 'La promoción ya venció o está desactivada.']);
            }
            $actuales = $this->productosPorPromocion([$id])->get($id, collect());
            $filas = $this->filasDetalle(collect(json_decode($promo->detalle_cervezas ?? '[]', true)),
                $actuales, $promo->porcentaje);
            DB::table('promociones')->where('id', $id)->update([
                'habilitada' => false, 'updated_at' => now(), 'detalle_cervezas' => $filas->toJson(),
            ]);
            $this->liberar($id);
        }, 3);

        return redirect()->route('promociones.index', request()->only('estado'))->with('success', 'Promoción desactivada.');
    }

    public function eliminar(int $id)
    {
        DB::transaction(function () use ($id) {
            $promo = DB::table('promociones')->lockForUpdate()->find($id);
            abort_unless($promo, 404);
            if ($promo->habilitada && now()->lt($promo->hasta)) {
                throw ValidationException::withMessages(['estado' => 'Para eliminar esta promoción, primero debés desactivarla.']);
            }
            $this->liberar($id);
            $evento = DB::table('push_eventos')->where('clave', \App\Services\EnviarPush::clavePromocion($promo))->lockForUpdate()->first();
            if ($evento) {
                DB::table('push_eventos')->where('id', $evento->id)->whereNull('procesado_en')
                    ->update(['procesado_en' => now()]);
                DB::table('push_entregas')->where('evento_id', $evento->id)->whereNull('terminada_en')
                    ->update(['terminada_en' => now()]);
            }
            DB::table('promociones')->where('id', $id)->delete();
        }, 3);

        return redirect()->route('promociones.index', request()->only('estado'))->with('success', 'Promoción eliminada.');
    }

    public function desactivarAnterior(int $id)
    {
        Cerveza::whereKey($id)->whereNull('promocion_id')->update([
            'precio_oferta' => null, 'oferta_desde' => null, 'oferta_hasta' => null,
        ]);

        return redirect()->route('promociones.index')->with('success', 'Oferta individual desactivada.');
    }

    private function productosPorPromocion(array $ids)
    {
        if (!$ids) return collect();
        return DB::table('cervezas as c')->leftJoin('marcas as m', 'm.id', '=', 'c.marca_id')
            ->whereIn('c.promocion_id', $ids)->orderBy('c.nombre')
            ->get(['c.id','c.nombre','c.precio','c.promocion_id','m.nombre as marca'])->groupBy('promocion_id');
    }

    private function filaPrecio(object $c, ?string $marca, int $porcentaje): array
    {
        return ['id' => $c->id, 'marca' => $marca, 'nombre' => $c->nombre,
            'original' => $c->precio, 'final' => Cerveza::calcularDescuento($c->precio, $porcentaje)];
    }

    private function filasDetalle($guardados, $actuales, int $porcentaje)
    {
        $porId = $actuales->keyBy('id');
        $filas = collect();
        foreach ($guardados as $fila) {
            if (is_string($fila)) {
                // En v2 y v3 solo se conservaba el texto de la cerveza.
                $c = $porId->first(fn ($c) => (($c->marca ? $c->marca.' · ' : '').$c->nombre) === $fila);
                if (!$c) {
                    $partes = explode(' · ', $fila, 2);
                    $filas->push(['marca' => count($partes) === 2 ? $partes[0] : null, 'nombre' => end($partes)]);
                }
                continue;
            }
            if (!$porId->has($fila['id'] ?? 0)) $filas->push($fila);
        }
        return $filas->concat($actuales->map(fn ($c) => $this->filaPrecio($c, $c->marca, $porcentaje)))->values();
    }

    private function liberar(int $id): void
    {
        Cerveza::where('promocion_id', $id)->update([
            'promocion_id' => null, 'oferta_porcentaje' => null, 'precio_oferta' => null,
            'oferta_desde' => null, 'oferta_hasta' => null,
        ]);
    }
}
