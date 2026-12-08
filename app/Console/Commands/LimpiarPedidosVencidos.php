<?php

namespace App\Console\Commands;

use App\Models\Pedido;
use Illuminate\Console\Command;

/** Marca como vencidos los pedidos pendientes cuya reserva ya caducó. */
class LimpiarPedidosVencidos extends Command
{
    protected $signature = 'pedidos:limpiar';

    protected $description = 'Marca como vencidos los pedidos pendientes cuya reserva ya caducó';

    public function handle(): int
    {
        $cantidad = Pedido::vencidos()->update([
            'estado' => Pedido::VENCIDO,
            'expira_en' => null,
        ]);

        $this->info($cantidad === 0
            ? 'No había pedidos vencidos.'
            : "Se marcaron {$cantidad} pedidos como vencidos.");

        return self::SUCCESS;
    }
}
