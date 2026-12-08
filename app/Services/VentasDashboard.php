<?php

namespace App\Services;

use App\Models\Factura;
use App\Models\Pedido;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class VentasDashboard
{
    public function obtener(): array
    {
        $zona = 'America/Argentina/Buenos_Aires';
        $ahora = CarbonImmutable::now($zona);
        $periodos = [
            'dia' => ['Hoy', $ahora->startOfDay(), $ahora->subDay()->startOfDay(), $ahora->subDay(), 'Ayer hasta la misma hora'],
            'semana' => ['Esta semana', $ahora->startOfWeek(1), $ahora->subWeek()->startOfWeek(1), $ahora->subWeek(), 'Mismo tramo de la semana anterior'],
            'mes' => ['Este mes', $ahora->startOfMonth(), $ahora->subMonthNoOverflow()->startOfMonth(), $ahora->subMonthNoOverflow(), 'Mismo tramo del mes anterior'],
        ];
        // created_at conserva la hora del cobro; fecha solo tiene precisión de día.
        // Las escrituras de esta aplicación están configuradas en UTC.
        $desde = $periodos['mes'][2]->min($periodos['semana'][2])->min($periodos['dia'][2]);
        $facturas = Factura::query()
            ->where('created_at', '>=', $desde->utc())
            ->where('created_at', '<=', $ahora->utc())
            ->get(['created_at', 'precio_total']);
        $cobros = $facturas->map(function ($factura) use ($zona) {
            return [
                'momento' => CarbonImmutable::instance($factura->created_at)->setTimezone($zona),
                'centavos' => (int) round((float) $factura->precio_total * 100),
            ];
        });
        $resultado = [];
        foreach ($periodos as $clave => [$titulo, $inicio, $inicioAnterior, $finAnterior, $comparacion]) {
            $actuales = $cobros->filter(fn ($c) => $c['momento']->betweenIncluded($inicio, $ahora));
            $anteriores = $cobros->filter(fn ($c) => $c['momento']->betweenIncluded($inicioAnterior, $finAnterior));
            $actual = $actuales->sum('centavos');
            $anterior = $anteriores->sum('centavos');
            $diferencia = $actual - $anterior;
            // Serie por intervalos: horas del día o días del calendario; no acumulada.
            $labels = [];
            $valores = [];
            $cursor = $clave === 'dia' ? $inicio->startOfHour() : $inicio;
            $agrupados = $actuales->groupBy(fn ($c) => $c['momento']->format($clave === 'dia' ? 'Y-m-d H' : 'Y-m-d'));
            while ($cursor <= $ahora) {
                $indice = $cursor->format($clave === 'dia' ? 'Y-m-d H' : 'Y-m-d');
                $labels[] = $cursor->format($clave === 'dia' ? 'H:00' : 'd/m');
                $valores[] = ($agrupados->get($indice)?->sum('centavos') ?? 0) / 100;
                $cursor = $clave === 'dia' ? $cursor->addHour() : $cursor->addDay();
            }
            $resultado[$clave] = [
                'titulo' => $titulo,
                'total' => $actual / 100,
                'anterior' => $anterior / 100,
                'diferencia' => $diferencia / 100,
                'porcentaje' => $anterior > 0 ? round($diferencia / $anterior * 100, 1) : null,
                'tendencia' => $diferencia > 0 ? 'sube' : ($diferencia < 0 ? 'baja' : 'igual'),
                'comparacion' => $comparacion,
                'cantidad' => $actuales->count(),
                'ticket_promedio' => $actuales->count() ? $actual / 100 / $actuales->count() : 0,
                'labels' => $labels,
                'valores' => $valores,
                'menos_vendidas' => $this->menosVendidas($inicio->utc(), $ahora->utc()),
                'rango' => $inicio->format('d/m/Y H:i').' — '.$ahora->format('d/m/Y H:i'),
            ];
        }
        return $resultado;
    }

    private function menosVendidas(CarbonImmutable $inicio, CarbonImmutable $fin): Collection
    {
        $unidadesVendidas = DB::table('pedido_items')
            ->join('pedidos', 'pedidos.id', '=', 'pedido_items.pedido_id')
            ->where('pedidos.estado', Pedido::PAGADO)
            ->whereExists(function ($facturas) use ($inicio, $fin) {
                $facturas->selectRaw('1')
                    ->from('facturas')
                    ->whereColumn('facturas.pedido_id', 'pedidos.id')
                    ->whereBetween('facturas.created_at', [$inicio, $fin]);
            })
            ->select('pedido_items.cerveza_id')
            ->selectRaw('SUM(pedido_items.cantidad) as total_vendido')
            ->groupBy('pedido_items.cerveza_id');

        return DB::table('cervezas')
            ->leftJoinSub($unidadesVendidas, 'ventas_por_cerveza', function ($join) {
                $join->on('cervezas.id', '=', 'ventas_por_cerveza.cerveza_id');
            })
            ->where('cervezas.stock', '>', 0)
            ->select('cervezas.nombre', 'cervezas.stock')
            ->selectRaw('COALESCE(ventas_por_cerveza.total_vendido, 0) as total_vendido')
            ->orderBy('total_vendido')
            ->orderByDesc('cervezas.stock')
            ->orderBy('cervezas.nombre')
            ->orderBy('cervezas.id')
            ->limit(5)
            ->get();
    }
}
