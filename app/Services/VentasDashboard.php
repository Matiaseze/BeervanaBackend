<?php

namespace App\Services;

use App\Models\Factura;
use App\Models\Pedido;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class VentasDashboard
{
    public function obtener(?string $fecha = null, ?string $inicioRango = null): array
    {
        $zona = 'America/Argentina/Buenos_Aires';
        $ahora = CarbonImmutable::now($zona);
        if ($fecha) {
            $ahora = CarbonImmutable::parse($fecha, $zona)->endOfDay()->min($ahora);
        }
        $periodos = [
            'semana' => ['Semana del '.$ahora->startOfWeek(1)->format('d/m'), $ahora->startOfWeek(1), $ahora->subWeek()->startOfWeek(1), $ahora->subWeek(), 'Semana anterior'],
            'mes' => [$ahora->locale('es')->isoFormat('MMMM YYYY'), $ahora->startOfMonth(), $ahora->subMonthNoOverflow()->startOfMonth(), $ahora->subMonthNoOverflow(), 'Mes anterior'],
            'anio' => ['Año '.$ahora->year, $ahora->startOfYear(), $ahora->subYearNoOverflow()->startOfYear(), $ahora->subYearNoOverflow(), 'Año anterior'],
        ];
        // created_at conserva la hora del cobro; fecha solo tiene precisión de día.
        // Las escrituras de esta aplicación están configuradas en UTC.
        $desde = $periodos['anio'][1]->min($periodos['semana'][1]);
        $dias = 0;
        if ($inicioRango !== null) {
            $primero = CarbonImmutable::parse($inicioRango, $zona)->startOfDay();
            $dias = (int) $primero->diffInDays($ahora->startOfDay()) + 1;
            $periodos['rango'] = ['Rango elegido', $primero, $primero->subDays($dias), $ahora->subDays($dias), 'Período anterior'];
            $desde = $desde->min($primero);
        }
        $consulta = Factura::query()->whereBetween('created_at', [$desde->utc(), $ahora->utc()->format('Y-m-d H:i:s.u')]);
        // Agrupar en la BD evita hidratar un año de modelos por cada visita.
        $hora = DB::getDriverName() === 'pgsql' ? "date_trunc('hour', created_at)" : 'created_at';
        $cobros = $consulta->toBase()->selectRaw("$hora as hora, sum(precio_total) as importe, count(*) as cantidad")
            ->groupByRaw($hora)->get()->map(fn ($f) => [
                'momento' => CarbonImmutable::parse($f->hora, 'UTC')->setTimezone($zona),
                'centavos' => (int) round($f->importe * 100),
                'cantidad' => (int) $f->cantidad,
            ]);
        $resultado = [];
        foreach ($periodos as $clave => [$titulo, $inicio, $inicioAnterior, $finAnterior, $comparacion]) {
            $actuales = $cobros->filter(fn ($c) => $c['momento']->betweenIncluded($inicio, $ahora));
            $actual = $actuales->sum('centavos');
            $anterior = (int) round(Factura::query()
                ->whereBetween('created_at', [$inicioAnterior->utc(), $finAnterior->utc()])->sum('precio_total') * 100);
            $diferencia = $actual - $anterior;
            $labels = $valores = $cantidades = [];
            $mensual = $clave === 'anio' || ($clave === 'rango' && $dias > 92);
            $formato = $mensual ? 'Y-m' : 'Y-m-d';
            $agrupados = $actuales->groupBy(fn ($c) => $c['momento']->format($formato));
            $cursor = $mensual ? $inicio->startOfMonth() : $inicio;
            while ($cursor <= $ahora) {
                $grupo = $agrupados->get($cursor->format($formato));
                $labels[] = match ($clave) {
                    'anio' => $cursor->locale('es')->isoFormat('MMM'),
                    'rango' => $mensual ? $cursor->locale('es')->isoFormat('MMM YY') : $cursor->format('d/m'),
                    'semana' => $cursor->locale('es')->isoFormat('ddd DD'),
                    default => $cursor->format('d/m'),
                };
                $valores[] = ($grupo?->sum('centavos') ?? 0) / 100;
                $cantidades[] = $grupo?->sum('cantidad') ?? 0;
                $cursor = $mensual ? $cursor->addMonth() : $cursor->addDay();
            }
            $cantidad = array_sum($cantidades);
            $resultado[$clave] = [
                'titulo' => $titulo,
                'total' => $actual / 100,
                'anterior' => $anterior / 100,
                'diferencia' => $diferencia / 100,
                'porcentaje' => $anterior > 0 ? round($diferencia / $anterior * 100, 1) : null,
                'tendencia' => $diferencia > 0 ? 'sube' : ($diferencia < 0 ? 'baja' : 'igual'),
                'comparacion' => $comparacion,
                'cantidad' => $cantidad,
                'ticket_promedio' => $cantidad ? $actual / 100 / $cantidad : 0,
                'cantidades' => $cantidades,
                'labels' => $labels,
                'valores' => $valores,
                'mas_vendidas' => $this->ranking($inicio->utc(), $ahora->utc(), true),
                'menos_vendidas' => $this->ranking($inicio->utc(), $ahora->utc(), false),
                'rango' => $inicio->format('d/m/Y H:i').' — '.$ahora->format('d/m/Y H:i'),
            ];
        }
        return $resultado;
    }

    private function ranking(CarbonImmutable $inicio, CarbonImmutable $fin, bool $mayores): Collection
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
            ->when($mayores,
                fn ($q) => $q->where('ventas_por_cerveza.total_vendido', '>', 0),
                fn ($q) => $q->where('cervezas.stock', '>', 0)
            )
            ->select('cervezas.nombre', 'cervezas.stock')
            ->selectRaw('COALESCE(ventas_por_cerveza.total_vendido, 0) as total_vendido')
            ->orderBy('total_vendido', $mayores ? 'desc' : 'asc')
            ->orderByDesc('cervezas.stock')
            ->orderBy('cervezas.nombre')
            ->orderBy('cervezas.id')
            ->limit(5)
            ->get();
    }
}
