<?php

namespace Tests\Feature;

use App\Models\Configuracion;
use App\Models\Pedido;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreaDatos;
use Tests\TestCase;

/**
 * El costo del envío, configurable desde el panel.
 *
 * Era una constante en el código: cambiarlo obligaba a editar el repositorio y
 * volver a desplegar. Lo que se prueba acá es que el valor nuevo llegue a los
 * tres lugares donde importa (el panel, la API que mira el carrito y el monto
 * que se cobra) y que no toque los pedidos ya hechos.
 */
class CostoEnvioTest extends TestCase
{
    use RefreshDatabase;
    use CreaDatos;

    private function admin(): User
    {
        return $this->crearUsuario(['rol' => User::ROL_ADMIN]);
    }

    /** Un pedido como lo arma la tienda, con el método de entrega elegido. */
    private function pedirComoCliente(string $metodoEntrega, int $cantidad = 1): array
    {
        $user = $this->crearUsuario();
        $cerveza = $this->crearCerveza(['precio' => 2500.00, 'stock' => 10]);

        return $this->postJson('/my_api/pedidos', [
            'items' => [['id' => $cerveza->id, 'cantidad' => $cantidad]],
            'medio_pago' => 'local',
            'metodo_entrega' => $metodoEntrega,
        ], $this->tokenDe($user))->assertCreated()->json('pedido');
    }

    // ── Quién puede entrar ───────────────────────────────────────────────────

    public function test_un_admin_ve_el_monto_vigente(): void
    {
        Configuracion::guardarCostoEnvio(1850.50);

        $this->actingAs($this->admin())
            ->get(route('admin.envio.edit'))
            ->assertOk()
            ->assertSee('Costo de envío')
            ->assertSee('1850.50');
    }

    public function test_sin_nada_configurado_se_muestra_el_default(): void
    {
        // Un ambiente recién migrado tiene la tabla vacía: tiene que seguir
        // cobrando lo mismo que antes de que la tabla existiera.
        $this->actingAs($this->admin())
            ->get(route('admin.envio.edit'))
            ->assertOk()
            ->assertSee(number_format(Pedido::COSTO_ENVIO, 2, '.', ''));
    }

    public function test_un_empleado_no_cambia_precios(): void
    {
        // Cobrar es su trabajo; fijar el precio del envío no.
        $empleado = $this->crearUsuario(['rol' => User::ROL_EMPLEADO]);

        $this->actingAs($empleado)
            ->get(route('admin.envio.edit'))
            ->assertRedirect(route('mostrador.index'));

        $this->actingAs($empleado)
            ->put(route('admin.envio.update'), ['costo_envio' => '1'])
            ->assertRedirect(route('mostrador.index'));

        $this->assertSame(0, Configuracion::count());
    }

    public function test_sin_sesion_no_se_configura_nada(): void
    {
        $this->get(route('admin.envio.edit'))->assertRedirect(route('login'));
        $this->put(route('admin.envio.update'), ['costo_envio' => '1'])
            ->assertRedirect(route('login'));

        $this->assertSame(0, Configuracion::count());
    }

    // ── Guardar el monto ─────────────────────────────────────────────────────

    public function test_el_admin_cambia_el_monto(): void
    {
        $this->actingAs($this->admin())
            ->put(route('admin.envio.update'), ['costo_envio' => '3500'])
            ->assertRedirect(route('admin.envio.edit'))
            ->assertSessionHas('exito');

        $this->assertSame(3500.0, Configuracion::costoEnvio());
    }

    public function test_se_puede_dejar_el_envio_gratis(): void
    {
        $this->actingAs($this->admin())
            ->put(route('admin.envio.update'), ['costo_envio' => '0'])
            ->assertSessionHas('exito');

        $this->assertSame(0.0, Configuracion::costoEnvio());
    }

    public function test_un_monto_invalido_no_se_guarda(): void
    {
        $admin = $this->admin();

        foreach (['-1', 'gratis', '', '1000000'] as $invalido) {
            $this->actingAs($admin)
                ->put(route('admin.envio.update'), ['costo_envio' => $invalido])
                ->assertSessionHasErrors('costo_envio');
        }

        // Nada de eso dejó el envío en un valor raro
        $this->assertSame((float) Pedido::COSTO_ENVIO, Configuracion::costoEnvio());
    }

    // ── Lo que ve y paga el cliente ──────────────────────────────────────────

    public function test_la_api_devuelve_el_monto_configurado(): void
    {
        // El frontend no tiene su propia copia: muestra lo que diga la API. Si
        // no reflejara el cambio, el carrito mostraría un total y el checkout
        // cobraría otro, que es el problema que la API vino a resolver.
        Configuracion::guardarCostoEnvio(4200);

        $this->getJson('/my_api/costo-envio')
            ->assertOk()
            ->assertJsonPath('costo_envio', 4200);
    }

    public function test_un_pedido_nuevo_cobra_el_monto_configurado(): void
    {
        Configuracion::guardarCostoEnvio(4200);

        $pedido = $this->pedirComoCliente(Pedido::ENTREGA_ENVIO, 2);

        $this->assertEquals(4200, $pedido['envio']);
        $this->assertEquals(5000 + 4200, $pedido['precio_total']);
    }

    public function test_quien_retira_por_el_local_sigue_sin_pagar_envio(): void
    {
        Configuracion::guardarCostoEnvio(4200);

        $pedido = $this->pedirComoCliente(Pedido::ENTREGA_RETIRO);

        $this->assertEquals(0, $pedido['envio']);
        $this->assertEquals(2500, $pedido['precio_total']);
    }

    public function test_cambiar_el_monto_no_toca_los_pedidos_ya_hechos(): void
    {
        // pedidos.envio guarda el monto del momento: el cliente paga lo que
        // aceptó, aunque mañana el envío salga el doble.
        $pedido = $this->pedirComoCliente(Pedido::ENTREGA_ENVIO);

        Configuracion::guardarCostoEnvio(9999);

        $guardado = Pedido::find($pedido['id']);

        $this->assertEquals(Pedido::COSTO_ENVIO, $guardado->envio);
        $this->assertEquals(2500 + Pedido::COSTO_ENVIO, (float) $guardado->precio_total);
    }
}
