<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Carrito;
use App\Models\Cerveza;
use Illuminate\Support\Facades\DB;

class CarritoController extends Controller
{
    private function conCarrito(Request $request, callable $operacion)
    {
        return DB::transaction(function () use ($request, $operacion) {
            $carrito = Carrito::firstOrCreate(['user_id' => $request->user()->id]);
            $carrito = Carrito::whereKey($carrito->id)->lockForUpdate()->firstOrFail();

            return $operacion($carrito);
        }, 3);
    }

    private function estado(Carrito $carrito): array
    {
        $carrito->load('items.cerveza');
        $cantidades = $carrito->items
            ->map(fn ($item) => [(int) $item->cerveza_id, (int) $item->cantidad])
            ->sort()->values()->all();

        return [...$carrito->toArray(), 'revision' => hash('sha256', json_encode($cantidades))];
    }

    public function ver(Request $request)
    {
        return $this->conCarrito($request, fn ($carrito) =>
            response()->json($this->estado($carrito))->header('Cache-Control', 'private, no-store')
        );
    }

    public function agregar(Request $request)
    {
        $datos = $request->validate([
            'cerveza_id' => 'required|exists:cervezas,id',
            'cantidad' => 'required|integer|min:1',
        ]);

        return $this->conCarrito($request, function ($carrito) use ($datos) {
            $item = $carrito->items()->firstOrNew(['cerveza_id' => $datos['cerveza_id']]);
            $item->cantidad += $datos['cantidad'];
            $item->save();

            return response()->json(['message' => 'Cerveza agregada al carrito']);
        });
    }

    public function quitar(Request $request, Cerveza $cerveza)
    {
        return $this->conCarrito($request, function ($carrito) use ($cerveza) {
            if (!$carrito->items()->where('cerveza_id', $cerveza->id)->delete()) {
                return response()->json(['message' => 'Esa cerveza no está en el carrito'], 404);
            }

            return response()->json(['message' => 'Cerveza eliminada del carrito']);
        });
    }

    public function vaciar(Request $request)
    {
        return $this->conCarrito($request, function ($carrito) {
            $carrito->items()->delete();

            return response()->json(['message' => 'Carrito vaciado']);
        });
    }

    public function sincronizar(Request $request)
    {
        $datos = $request->validate([
            'items' => 'present|array',
            'items.*.cerveza_id' => 'required|integer|distinct|exists:cervezas,id',
            'items.*.cantidad' => 'required|integer|min:1',
            'revision' => 'required|string|size:64',
        ]);

        return $this->conCarrito($request, function ($carrito) use ($datos) {
            $estado = $this->estado($carrito);
            if ($estado['revision'] !== $datos['revision']) {
                // Si el primer intento se guardó pero se perdió su respuesta, el reintento ya está aplicado.
                $actual = collect($estado['items'])->mapWithKeys(fn ($item) => [
                    (int) $item['cerveza_id'] => (int) $item['cantidad'],
                ])->sortKeys()->all();
                $solicitado = collect($datos['items'])->mapWithKeys(fn ($item) => [
                    (int) $item['cerveza_id'] => (int) $item['cantidad'],
                ])->sortKeys()->all();

                return response()->json($estado, $actual === $solicitado ? 200 : 409)
                    ->header('Cache-Control', 'private, no-store');
            }

            $carrito->items()->delete();
            $carrito->items()->createMany($datos['items']);

            return response()->json($this->estado($carrito))->header('Cache-Control', 'private, no-store');
        });
    }
}
