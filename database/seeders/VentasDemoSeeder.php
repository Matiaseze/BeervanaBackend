<?php

namespace Database\Seeders;

use App\Models\Pago;
use App\Models\Pedido;
use App\Services\RegistrarCobro;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

class VentasDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment('local', 'testing') || getenv('BV_DEMO') !== 'SI'
            || DB::getDriverName() !== 'pgsql') {
            throw new RuntimeException('Usá una copia PostgreSQL local de demostración y habilitá BV_DEMO=SI.');
        }

        DB::transaction(function () {
            DB::select('select pg_advisory_xact_lock(70431256)');
            if (DB::table('users')->where('email', 'like', 'bv-demo-%@example.invalid')->exists()) {
                $this->command?->warn('Ya existe una simulación. No se agregó ningún registro.');
                return;
            }
            $productos = DB::table('cervezas as c')->join('marcas as m', 'm.id', '=', 'c.marca_id')
                ->where('c.precio', '>', 0)->orderBy('c.id')->pluck('c.precio', 'c.id')->all();
            if (!$productos) {
                throw new RuntimeException('Se necesita una copia con cervezas, marcas y precios positivos.');
            }

            $ahora = CarbonImmutable::now('America/Argentina/Buenos_Aires');
            $inicio = $ahora->startOfYear()->subYear();
            $clave = Hash::make(Str::random(80));
            $clientes = $personal = [];
            foreach (['admin' => 2, 'empleado' => 4, 'cliente' => 180] as $rol => $n) {
                for ($i = 1; $i <= $n; $i++) {
                    $id = DB::table('users')->insertGetId([
                        'name' => "Demo $rol $i", 'email' => "bv-demo-$rol-$i@example.invalid",
                        'password' => $clave, 'rol' => $rol, 'super_admin' => false,
                        'bloqueado_en' => $ahora->utc(), 'created_at' => $inicio->subDays(7)->utc(),
                        'updated_at' => $ahora->utc(),
                    ]);
                    if ($rol === 'cliente') $clientes[] = $id;
                    else $personal[] = $id;
                }
            }
            // Histórico con reposición implícita. Nunca tocar el stock ni reservas actuales.
            $flete = (int) round(Pedido::costoEnvioPara(Pedido::ENTREGA_ENVIO) * 100);
            $lote = [];
            $total = 0;
            $codigos = array_fill_keys(DB::table('pedidos')->pluck('codigo')->all(), true);
            $alfabeto = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
            for ($dia = $inicio; $dia <= $ahora; $dia = $dia->addDay()) {
                $temporada = [1.4,1.25,1,.88,.83,.76,.9,.85,1,1.12,1.22,1.6][$dia->month - 1];
                $factor = in_array($dia->dayOfWeekIso, [5,6]) ? 1.7 : 1;
                $n = (int) round(random_int(4, 13) * $temporada * $factor * ($dia->year === $ahora->year ? 1.18 : 1));
                for ($j = 0; $j < $n; $j++) {
                    $hora = random_int(1, 100) <= 55 ? random_int(17, 22) : random_int(10, 16);
                    $cobro = $dia->setTime($hora, random_int(0,59), random_int(0,59))->utc();
                    if ($cobro > $ahora) continue;
                    $creado = $cobro->subMinutes(random_int(4, 110));
                    $envio = random_int(1, 100) <= 28;
                    $cajero = $envio || random_int(1, 100) <= 20 ? null : $personal[array_rand($personal)];
                    $mp = !$cajero || random_int(1, 100) <= 35;
                    $importe = $envio ? $flete : 0;
                    $items = [];
                    foreach ((array) array_rand($productos, min(count($productos), random_int(1,5))) as $cerveza) {
                        $cantidad = random_int(1, 4);
                        $precio = (int) round($productos[$cerveza] * 100);
                        $importe += $precio * $cantidad;
                        $items[] = ['cerveza_id' => $cerveza, 'cantidad' => $cantidad, 'precio_unitario' => $precio / 100,
                            'subtotal' => $precio * $cantidad / 100, 'created_at' => $creado, 'updated_at' => $creado];
                    }
                    do {
                        $codigo = 'BV-D';
                        for ($i = 0; $i < 5; $i++) $codigo .= $alfabeto[random_int(0, strlen($alfabeto) - 1)];
                    } while (isset($codigos[$codigo]));
                    $codigos[$codigo] = true;
                    $total++;
                    $pedido = ['codigo' => $codigo, 'user_id' => $clientes[array_rand($clientes)],
                        'estado' => Pedido::PAGADO, 'metodo_entrega' => $envio ? Pedido::ENTREGA_ENVIO : Pedido::ENTREGA_RETIRO,
                        'envio' => $envio ? $flete / 100 : 0, 'precio_total' => $importe / 100,
                        'created_at' => $creado, 'updated_at' => $cobro];
                    $lote[] = compact('pedido', 'items', 'cajero', 'mp');
                    if (count($lote) === 300) {
                        $this->guardar($lote);
                        $lote = [];
                    }
                }
            }
            if ($lote) $this->guardar($lote);

            $ventas = DB::table('pedidos as p')->whereIn('p.user_id', $clientes)
                ->join('facturas as f', 'f.pedido_id', '=', 'p.id')
                ->leftJoin('pagos as g', 'g.pedido_id', '=', 'p.id')
                ->whereColumn('f.user_id', 'p.user_id')->whereColumn('f.precio_total', 'p.precio_total')
                ->whereRaw('p.precio_total = p.envio + (select sum(i.cantidad * i.precio_unitario) from pedido_items i where i.pedido_id=p.id)')
                ->whereRaw("((f.medio_pago='efectivo' and g.id is null) or (f.medio_pago='mercadopago' and g.monto=p.precio_total and g.estado='aprobado'))");
            if ($ventas->count() !== $total) throw new RuntimeException('Descuadre de ventas. Se revierte la simulación.');
            $this->command?->info("$total ventas simuladas verificadas.");
        });
    }

    private function guardar(array $lote): void
    {
        $pedidos = array_column($lote, 'pedido');
        DB::table('pedidos')->insert($pedidos);
        $ids = DB::table('pedidos')->whereIn('codigo', array_column($pedidos, 'codigo'))->pluck('id', 'codigo');
        $items = $facturas = $pagos = $avisos = $recibos = [];
        foreach ($lote as $fila) {
            $p = $fila['pedido'];
            $id = $ids[$p['codigo']];
            $hora = $p['updated_at'];
            $base = ['pedido_id' => $id, 'user_id' => $p['user_id']];
            foreach ($fila['items'] as $item) $items[] = ['pedido_id' => $id] + $item;
            $facturas[] = $base + ['fecha' => $hora->toDateString(), 'precio_total' => $p['precio_total'],
                'cobrado_por' => $fila['cajero'], 'medio_pago' => $fila['mp'] ? RegistrarCobro::MERCADO_PAGO : RegistrarCobro::EFECTIVO,
                'created_at' => $hora, 'updated_at' => $hora];
            if ($fila['mp']) {
                $pagos[] = ['pedido_id' => $id, 'iniciado_por' => $fila['cajero'],
                    'origen' => $fila['cajero'] ? Pago::ORIGEN_MOSTRADOR : Pago::ORIGEN_TIENDA,
                    'payment_id' => 'DEMO-'.$p['codigo'], 'estado' => Pago::APROBADO,
                    'detalle_estado' => 'simulado', 'monto' => $p['precio_total'], 'pagado_en' => $hora,
                    'created_at' => $p['created_at'], 'updated_at' => $hora];
            }
            $avisos[] = $base + ['created_at' => $p['created_at'], 'leido_en' => $hora];
            $recibos[] = $base + ['created_at' => $hora, 'leido_en' => $hora];
        }
        DB::table('pedido_items')->insert($items);
        DB::table('facturas')->insert($facturas);
        if ($pagos) DB::table('pagos')->insert($pagos);
        $numeros = DB::table('facturas')->whereIn('pedido_id', $ids->values())->pluck('id','pedido_id');
        foreach ($recibos as $k => $r) $recibos[$k]['factura_id'] = $numeros[$r['pedido_id']];
        DB::table('avisos_de_pedido')->insert($avisos);
        DB::table('avisos_de_pago')->insert($recibos);
    }
}
