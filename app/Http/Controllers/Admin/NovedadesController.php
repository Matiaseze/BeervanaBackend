<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Cerveza;
use App\Models\Pago;
use App\Models\Pedido;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NovedadesController extends Controller
{
    private const TITULOS = [
        'pedido' => 'Nuevo pedido confirmado',
        'pedido_pendiente' => 'Pago online iniciado',
        'acreditado' => 'Pago acreditado',
        'revision' => 'Pago en revisión',
    ];

    public function index(Request $request)
    {
        $avisos = $this->avisos()
            ->leftJoin('admin_novedades_leidas as lecturas', function ($join) use ($request) {
                $join->on('lecturas.pedido_id', '=', 'avisos.pedido_id')
                    ->on('lecturas.tipo', '=', 'avisos.tipo')
                    ->where('lecturas.user_id', $request->user()->id);
            });

        $sinLeer = (clone $avisos)->whereNull('lecturas.user_id')->count();
        $notificaciones = $avisos
            ->orderByRaw('CASE WHEN lecturas.user_id IS NULL THEN 0 ELSE 1 END')
            ->orderByDesc('avisos.fecha')
            ->orderByDesc('avisos.pedido_id')
            ->orderBy('avisos.tipo')
            ->limit(20)
            ->get(['avisos.*', 'lecturas.user_id as lector'])
            ->map(fn ($aviso) => [
                'titulo' => self::TITULOS[$aviso->tipo],
                'codigo' => $aviso->codigo,
                'leido' => $aviso->lector !== null,
                'url' => route('mostrador.index', ['codigo' => $aviso->codigo]),
                'lectura' => route('admin.novedades.leer', [$aviso->tipo, $aviso->pedido_id]),
            ]);

        $stock = Cerveza::where('stock', '<=', DashboardController::UMBRAL_STOCK_BAJO)
            ->selectRaw('COUNT(CASE WHEN stock <= 0 THEN 1 END) AS agotadas, COUNT(CASE WHEN stock > 0 THEN 1 END) AS bajas')
            ->first();

        return response()->json([
            'sinLeer' => $sinLeer,
            'pedidosActivos' => Pedido::reservando()->conMedioElegido()->get(['codigo', 'estado']),
            'notificaciones' => $notificaciones,
            'agotadas' => (int) $stock->agotadas,
            'bajas' => (int) $stock->bajas,
        ])->header('Cache-Control', 'no-store');
    }

    public function leer(Request $request, string $tipo, int $pedido)
    {
        abort_unless($this->avisos()->where('tipo', $tipo)->where('pedido_id', $pedido)->exists(), 404);

        DB::table('admin_novedades_leidas')->insertOrIgnore([
            'user_id' => $request->user()->id,
            'pedido_id' => $pedido,
            'tipo' => $tipo,
        ]);

        return response()->noContent();
    }

    private function avisos(): Builder
    {
        $pedidos = Pedido::reservando()->conMedioElegido()->toBase()
            ->selectRaw("id as pedido_id, codigo, updated_at as fecha,
                CASE WHEN estado = ? THEN 'pedido' ELSE 'pedido_pendiente' END as tipo", [Pedido::CONFIRMADO]);

        $acreditados = DB::table('facturas')
            ->join('pedidos', 'pedidos.id', '=', 'facturas.pedido_id')
            ->where('facturas.created_at', '>=', now()->subDays(7))
            ->selectRaw("pedidos.id as pedido_id, pedidos.codigo, facturas.created_at as fecha, 'acreditado' as tipo");

        $enRevision = DB::query()
            ->fromSub(Pedido::reservando()->select('id', 'codigo')->toBase(), 'pedidos')
            ->join('pagos', 'pagos.pedido_id', '=', 'pedidos.id')
            ->where('pagos.estado', Pago::EN_PROCESO)
            ->groupBy('pedidos.id', 'pedidos.codigo')
            ->selectRaw("pedidos.id as pedido_id, pedidos.codigo, MAX(pagos.updated_at) as fecha, 'revision' as tipo");

        return DB::query()->fromSub($pedidos->unionAll($acreditados)->unionAll($enRevision), 'avisos');
    }
}
