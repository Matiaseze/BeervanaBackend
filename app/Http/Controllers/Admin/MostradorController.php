<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\CobroImposible;
use App\Http\Controllers\Controller;
use App\Models\Pedido;
use App\Services\RegistrarCobro;
use Illuminate\Http\Request;

/** Pantalla de cobro presencial. */
class MostradorController extends Controller
{
    public function index(Request $request)
    {
        $buscado = trim((string) $request->query('codigo'));

        $datosCola = $this->cola($buscado);

        if ($request->boolean('cola') && $request->ajax()) {
            return response()->view('admin.partials.cola-mostrador', $datosCola)
                ->header('Cache-Control', 'no-store');
        }

        $encontrado = $buscado === ''
            ? null
            : Pedido::with('items.cerveza', 'user', 'factura')
                ->where('codigo', strtoupper($buscado))
                ->first();

        return view('admin.mostrador', [
            ...$datosCola,
            'buscado' => $buscado,
            'encontrado' => $encontrado,
            'sinResultado' => $buscado !== '' && ! $encontrado,
        ]);
    }

    private function cola(string $buscado): array
    {
        $confirmados = Pedido::with('items.cerveza', 'user')
            ->reservando()
            ->where('estado', Pedido::CONFIRMADO)
            ->when($buscado !== '', fn ($query) => $query->where('codigo', '<>', strtoupper($buscado)))
            ->orderBy('expira_en')
            ->get();

        return [
            'confirmados' => $confirmados,
        ];
    }

    /** Registra el cobro: baja el stock y emite la factura. */
    public function cobrar(Request $request, RegistrarCobro $cobro, $id)
    {
        $pedido = Pedido::findOrFail($id);

        try {
            // El descuento de stock y la emisión de la factura viven en el
            // servicio: el cobro entra por acá, por la API y por el webhook de
            // Mercado Pago, y las tres tienen que hacer exactamente lo mismo.
            $cobro->registrar($pedido, $request->user()->id, RegistrarCobro::EFECTIVO);
        } catch (CobroImposible $e) {
            return back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            return back()->with('error', 'No se pudo cobrar: '.$e->getMessage());
        }

        return redirect()
            ->route('mostrador.index')
            ->with('exito', "Cobrado el pedido {$pedido->codigo} por \${$pedido->precio_total}.");
    }
}
