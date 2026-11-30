<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Cerveza;
use App\Services\DestacadasHome;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DestacadasHomeController extends Controller
{
    public function index(DestacadasHome $seleccion)
    {
        $destacadas = $this->destacadas($seleccion);
        $catalogo = Cerveza::query()->conDisponibilidad()->orderBy('nombre')->orderBy('id')->get();
        $posicionesHome = $seleccion->publicadas(Cerveza::query())->get()->pluck('id')->flip();
        $limite = DestacadasHome::LIMITE_HOME;
        $version = $this->version($destacadas);

        return view('cervezas.destacadas', compact('destacadas', 'catalogo', 'limite', 'version', 'posicionesHome'));
    }

    public function update(Request $request, DestacadasHome $seleccion)
    {
        $datos = $request->validate([
            'version' => ['required', 'string', 'size:64'],
            'accion' => ['required', 'in:reemplazar,quitar,editar'],
            'anterior' => ['required_if:accion,reemplazar,quitar', 'integer', 'min:1'],
            'nueva' => ['required_if:accion,reemplazar', 'integer', 'min:1'],
            'cervezas' => ['sometimes', 'array', 'max:10000'],
            'cervezas.*' => ['required', 'integer', 'min:1', 'distinct'],
        ]);

        DB::transaction(function () use ($datos, $seleccion) {
            // Bloquear también candidatas para serializar cambios simultáneos de selección.
            $catalogo = Cerveza::query()->orderBy('id')->lockForUpdate()->pluck('id');
            $actuales = $this->destacadas($seleccion);
            if (!hash_equals($this->version($actuales), $datos['version'])) {
                throw ValidationException::withMessages(['seleccion' => 'La selección cambió. Revisá el orden actual e intentá de nuevo.']);
            }

            $ids = $actuales->pluck('id')->map(fn ($id) => (int) $id)->all();
            $limite = DestacadasHome::LIMITE_HOME;
            if ($datos['accion'] === 'editar') {
                $ids = array_values(array_map('intval', $datos['cervezas'] ?? []));
            } else {
                $limite = max($limite, count($ids));
                $posicion = array_search((int) $datos['anterior'], $ids, true);
                if ($posicion === false) {
                    throw ValidationException::withMessages(['seleccion' => 'La cerveza ya no está en la selección.']);
                }

                if ($datos['accion'] === 'quitar') {
                    array_splice($ids, $posicion, 1);
                } else {
                    $nueva = (int) $datos['nueva'];
                    if (in_array($nueva, $ids, true)) {
                        throw ValidationException::withMessages(['seleccion' => 'Elegí una cerveza que aún no esté en la selección.']);
                    }
                    $ids[$posicion] = $nueva;
                }
            }

            if (count($ids) > $limite || collect($ids)->diff($catalogo)->isNotEmpty()) {
                throw ValidationException::withMessages(['seleccion' => 'Revisá el límite de posiciones y que todas las cervezas sigan en el catálogo.']);
            }

            $quitar = Cerveza::query()->where('destacado', true);
            if ($ids !== []) {
                $quitar->whereNotIn('id', $ids);
            }
            $quitar->update(['destacado' => false, 'orden_destacado' => 0]);

            foreach ($ids as $orden => $id) {
                Cerveza::whereKey($id)->update(['destacado' => true, 'orden_destacado' => $orden]);
            }
        }, 3);

        return redirect()->route('cervezas.destacadas.index')->with('success', 'Destacadas actualizadas.');
    }

    private function destacadas(DestacadasHome $seleccion): Collection
    {
        return $seleccion->ordenar(Cerveza::query()->conDisponibilidad()->where('destacado', true))->get();
    }

    private function version(Collection $destacadas): string
    {
        return hash('sha256', $destacadas->map(fn (Cerveza $cerveza) => $cerveza->id.':'.$cerveza->orden_destacado)->implode(','));
    }
}
