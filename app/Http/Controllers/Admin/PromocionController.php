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

        return view('promociones.index', [
            'promociones' => $lista->paginate(20)->appends(['estado' => $filtro]),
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

            $campos = [
                'nombre' => $datos['nombre'], 'porcentaje' => $datos['porcentaje'],
                'desde' => $desde, 'hasta' => $hasta, 'updated_at' => now(),
            ];
            if ($id === null) {
                $id = DB::table('promociones')->insertGetId($campos + ['created_at' => now()]);
            } else {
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
            DB::table('promociones')->where('id', $id)->update(['habilitada' => false, 'updated_at' => now()]);
            $this->liberar($id);
        }, 3);

        return redirect()->route('promociones.index', request()->only('estado'))->with('success', 'Promoción desactivada.');
    }

    public function eliminar(int $id)
    {
        DB::transaction(function () use ($id) {
            abort_unless(DB::table('promociones')->lockForUpdate()->find($id), 404);
            $this->liberar($id);
            $evento = DB::table('push_eventos')->where('clave', "promocion:$id")->lockForUpdate()->first();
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

    private function liberar(int $id): void
    {
        Cerveza::where('promocion_id', $id)->update([
            'promocion_id' => null, 'oferta_porcentaje' => null, 'precio_oferta' => null,
            'oferta_desde' => null, 'oferta_hasta' => null,
        ]);
    }
}
