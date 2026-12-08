<?php

namespace App\Services;

use App\Models\Cerveza;
use App\Models\Pedido;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class DestacadasHome
{
    public const LIMITE_HOME = 3;

    public function publicadas(Builder $cervezas): Builder
    {
        return $this->ordenar($cervezas->disponibles())
            ->where(function ($query) {
                $query->where('destacado', true)->orWhere('ventas_home.unidades', '>', 0);
            })
            ->limit(self::LIMITE_HOME);
    }

    public function ordenar(Builder $cervezas): Builder
    {
        $ventas = DB::table('pedido_items as pi')
            ->join('pedidos as p', 'p.id', '=', 'pi.pedido_id')
            ->join('facturas as f', 'f.pedido_id', '=', 'p.id')
            ->where('p.estado', Pedido::PAGADO)
            ->where('f.fecha', '>=', now()->subDays(30))
            ->select('pi.cerveza_id')->selectRaw('sum(pi.cantidad) as unidades')
            ->groupBy('pi.cerveza_id');

        return $cervezas
            ->leftJoinSub($ventas, 'ventas_home', function ($join) {
                $join->on('ventas_home.cerveza_id', '=', 'cervezas.id');
            })
            ->orderByDesc('destacado')->orderBy('orden_destacado')
            ->orderByDesc('ventas_home.unidades')->orderBy('cervezas.id');
    }
}
