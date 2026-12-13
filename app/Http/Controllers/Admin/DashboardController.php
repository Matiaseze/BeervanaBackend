<?php

namespace App\Http\Controllers\Admin;

use App\Models\Cerveza;
use App\Services\VentasDashboard;
use App\Models\Factura;
use App\Models\Pedido;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
class DashboardController extends Controller
{
    public const UMBRAL_STOCK_BAJO = 10;

    public function index(Request $request)
{
    // Solo una vez traemos las cervezas paginadas
    $cervezasPaginadas = Cerveza::with('marca')->paginate(10);

    // Solo contamos directamente sin traer todos los registros
    $totalCervezas = Cerveza::count();

    // Sumamos el stock directamente con agregación
    $totalStock = Cerveza::sum('stock');

    // Ahora sí son pedidos pendientes de verdad: los que reservan stock
    $pedidosPendientes = Pedido::reservando()->conMedioElegido()->count();
    $comprasPagadas = Pedido::where('estado', Pedido::PAGADO)->count();

    // Top cervezas vendidas
    $topCervezas = DB::table('pedido_items')
        ->join('pedidos', 'pedido_items.pedido_id', '=', 'pedidos.id')
        ->join('cervezas', 'pedido_items.cerveza_id', '=', 'cervezas.id')
        ->select('cervezas.nombre', DB::raw('SUM(pedido_items.cantidad) as total_vendido'))
        ->where('pedidos.estado', Pedido::PAGADO)
        ->groupBy('cervezas.nombre')
        ->orderByDesc('total_vendido')
        ->limit(5)
        ->get();

    $stockPorMarca = DB::table('marcas')
        ->leftJoin('cervezas', 'cervezas.marca_id', '=', 'marcas.id')
        ->groupBy('marcas.id', 'marcas.nombre')
        ->orderBy('marcas.id')
        ->selectRaw('marcas.nombre, COALESCE(SUM(cervezas.stock), 0) as total_stock')
        ->pluck('total_stock', 'nombre');

    // Facturación por cerveza
    $facturacionPorCerveza = DB::table('pedido_items')
        ->join('cervezas', 'pedido_items.cerveza_id', '=', 'cervezas.id')
        ->join('pedidos', 'pedido_items.pedido_id', '=', 'pedidos.id')
        ->where('pedidos.estado', Pedido::PAGADO)
        ->select('cervezas.nombre as cerveza', DB::raw('SUM(pedido_items.subtotal) as total_facturado'))
        ->groupBy('cervezas.nombre')
        ->orderByDesc('total_facturado')
        ->limit(10)
        ->get();

    $umbralStockBajo = self::UMBRAL_STOCK_BAJO;
    $alertas = Cerveza::where('stock', '<=', $umbralStockBajo)
        ->orderBy('stock')
        ->orderBy('nombre')
        ->get(['id', 'nombre', 'stock']);
    $totalStockCritico = $alertas->count();

    $hoy = now('America/Argentina/Buenos_Aires')->toDateString();
    $fechas = $request->validate([
        'desde' => 'required_with:hasta|date_format:Y-m-d|after_or_equal:2000-01-01|before_or_equal:'.$hoy,
        'hasta' => 'required_with:desde|date_format:Y-m-d|after_or_equal:desde|before_or_equal:'.$hoy,
        'corte' => 'sometimes|date_format:Y-m-d|after_or_equal:2000-01-01|before_or_equal:'.$hoy,
    ], ['hasta.after_or_equal' => 'Hasta debe ser igual o posterior a Desde.']);
    $hasta = $fechas['hasta'] ?? $fechas['corte'] ?? $hoy;
    $desde = $fechas['desde'] ?? substr($hasta, 0, 4).'-01-01';
    $ventas = app(VentasDashboard::class)->obtener($hasta, $fechas['desde'] ?? null);

    return view('admin.dashboard', compact(
        'ventas', 'hoy', 'desde', 'hasta',
        'cervezasPaginadas',
        'totalCervezas',
        'totalStock',
        'pedidosPendientes',
        'totalStockCritico',
        'topCervezas',
        'stockPorMarca',
        'facturacionPorCerveza',
        'umbralStockBajo',
        'alertas'
    ));
}

}