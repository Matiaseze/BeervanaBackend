<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreaDatos;
use Tests\TestCase;

/**
 * Baja de una cuenta.
 *
 * Es una baja lógica: la fila sobrevive, porque las facturas guardan quién
 * atendió y los pedidos a nombre de quién se hicieron. Lo que desaparece es la
 * cuenta del panel, de los dos listados y también del filtro de bloqueados.
 *
 * Quién puede dar de baja a quién:
 *   super admin   cualquiera (personal y clientes), menos a sí mismo
 *   admin común   solo empleados
 *   empleado      nadie, ni siquiera entra a la pantalla
 */
class EliminarUsuariosTest extends TestCase
{
    use RefreshDatabase;
    use CreaDatos;

    private function admin(array $attrs = []): User
    {
        return $this->crearUsuario(array_merge(['rol' => User::ROL_ADMIN], $attrs));
    }

    private function empleado(array $attrs = []): User
    {
        return $this->crearUsuario(array_merge(['rol' => User::ROL_EMPLEADO], $attrs));
    }

    private function superAdmin(): User
    {
        return $this->crearUsuario(['rol' => User::ROL_ADMIN, 'super_admin' => true]);
    }

    private function eliminar(User $quien, User $aQuien)
    {
        return $this->actingAs($quien)->delete("/usuarios/{$aQuien->id}");
    }

    /** La fila sigue existiendo pero con fecha de baja. */
    private function assertDadoDeBaja(User $usuario): void
    {
        $this->assertDatabaseHas('users', ['id' => $usuario->id]);
        $this->assertNotNull(User::withTrashed()->find($usuario->id)->deleted_at);
        $this->assertNull(User::find($usuario->id), 'Sigue apareciendo en las consultas normales.');
    }

    // ── El super admin llega a todos ─────────────────────────────────────────

    public function test_el_super_admin_da_de_baja_a_un_empleado(): void
    {
        $super = $this->superAdmin();
        $empleado = $this->empleado(['name' => 'Se Fue']);

        $this->eliminar($super, $empleado)->assertSessionHas('exito');

        $this->assertDadoDeBaja($empleado);
    }

    public function test_el_super_admin_da_de_baja_a_otro_administrador(): void
    {
        // Antes había que degradarlo a empleado primero. Ya no: el super admin
        // lo da de baja directamente.
        $super = $this->superAdmin();
        $admin = $this->admin();

        $this->eliminar($super, $admin)->assertSessionHas('exito');

        $this->assertDadoDeBaja($admin);
    }

    public function test_el_super_admin_da_de_baja_a_un_cliente(): void
    {
        $super = $this->superAdmin();
        $cliente = $this->crearUsuario();

        $this->eliminar($super, $cliente)->assertSessionHas('exito');

        $this->assertDadoDeBaja($cliente);
    }

    public function test_el_super_admin_no_se_elimina_a_si_mismo(): void
    {
        $super = $this->superAdmin();

        $this->eliminar($super, $super)
            ->assertSessionHas('error', 'No podés eliminar tu propia cuenta.');

        $this->assertNotNull(User::find($super->id));
    }

    // ── El admin común solo llega a los empleados ────────────────────────────

    public function test_un_admin_comun_da_de_baja_a_un_empleado(): void
    {
        $admin = $this->admin();
        $empleado = $this->empleado();

        $this->eliminar($admin, $empleado)->assertSessionHas('exito');

        $this->assertDadoDeBaja($empleado);
    }

    public function test_un_admin_comun_no_da_de_baja_a_otro_administrador(): void
    {
        $admin = $this->admin();
        $otro = $this->admin();

        $this->eliminar($admin, $otro)
            ->assertSessionHas('error', 'Solo el super administrador puede eliminar a un administrador.');

        $this->assertNotNull(User::find($otro->id));
    }

    public function test_tampoco_si_ese_administrador_esta_bloqueado(): void
    {
        // Bloquearlo no lo vuelve eliminable: sigue siendo un administrador.
        $super = $this->superAdmin();
        $admin = $this->admin();
        $otroAdmin = $this->admin();

        $this->actingAs($super)->post("/usuarios/{$admin->id}/bloquear")->assertSessionHas('exito');

        $this->eliminar($otroAdmin, $admin->fresh())
            ->assertSessionHas('error', 'Solo el super administrador puede eliminar a un administrador.');

        $this->assertNotNull(User::find($admin->id));
    }

    public function test_un_admin_comun_no_puede_degradar_al_admin_para_despues_eliminarlo(): void
    {
        // La puerta de atrás evidente: si pudiera degradarlo a empleado,
        // tendría la baja de un administrador en dos pasos.
        $admin = $this->admin();
        $otro = $this->admin();

        $this->actingAs($admin)->patch("/usuarios/{$otro->id}/rol", ['rol' => User::ROL_EMPLEADO])
            ->assertSessionHas('error', 'Solo el super administrador puede cambiar el rol de un administrador.');

        $this->assertSame(User::ROL_ADMIN, $otro->fresh()->rol);
    }

    public function test_un_admin_comun_no_da_de_baja_a_un_cliente(): void
    {
        $admin = $this->admin();
        $cliente = $this->crearUsuario();

        $this->eliminar($admin, $cliente)->assertSessionHas('error');

        $this->assertNotNull(User::find($cliente->id));
    }

    public function test_al_super_admin_no_lo_elimina_nadie(): void
    {
        $super = $this->superAdmin();
        $admin = $this->admin();

        $this->eliminar($admin, $super)
            ->assertSessionHas('error', 'Al super administrador no se lo puede eliminar.');

        $this->assertNotNull(User::find($super->id));
    }

    public function test_un_empleado_no_puede_eliminar(): void
    {
        $empleado = $this->empleado();
        $otro = $this->empleado();

        $this->eliminar($empleado, $otro)->assertRedirect(route('mostrador.index'));

        $this->assertNotNull(User::find($otro->id));
    }

    // ── Qué pasa con la cuenta dada de baja ──────────────────────────────────

    public function test_la_baja_le_corta_las_sesiones_abiertas(): void
    {
        // Sin esto seguiría operando con el token que ya tenía.
        $super = $this->superAdmin();
        $empleado = $this->empleado();
        $this->tokenDe($empleado);

        $this->assertDatabaseCount('personal_access_tokens', 1);

        $this->app['auth']->forgetGuards();
        $this->eliminar($super, $empleado)->assertSessionHas('exito');

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_la_cuenta_dada_de_baja_no_vuelve_a_entrar(): void
    {
        $super = $this->superAdmin();
        $empleado = $this->empleado(['password' => \Illuminate\Support\Facades\Hash::make('secret123')]);

        $this->eliminar($super, $empleado)->assertSessionHas('exito');
        $this->app['auth']->forgetGuards();

        $this->post('/login', ['email' => $empleado->email, 'password' => 'secret123'])
            ->assertSessionHasErrors();
        $this->assertGuest();
    }

    public function test_desaparece_de_los_tres_filtros_del_listado(): void
    {
        $super = $this->superAdmin();
        $empleado = $this->empleado(['name' => 'Fantasma Visible']);

        // Bloqueado y todo, para el peor caso: tiene que irse igual del filtro
        // de bloqueados, que es donde uno iría a buscarlo.
        $this->actingAs($super)->post("/usuarios/{$empleado->id}/bloquear")->assertSessionHas('exito');
        $this->actingAs($super)->get('/usuarios?personal=bloqueados')->assertSee('Fantasma Visible');

        $this->eliminar($super, $empleado->fresh())->assertSessionHas('exito');

        // El aviso de exito dice el nombre de la cuenta dada de baja, asi que
        // una primera visita lo mostraria igual. Se consume antes de mirar.
        $this->actingAs($super)->get('/usuarios');

        foreach (['activos', 'todos', 'bloqueados'] as $filtro) {
            $this->actingAs($super)->get("/usuarios?personal={$filtro}")
                ->assertOk()
                ->assertDontSee('Fantasma Visible');
        }
    }

    public function test_el_email_sigue_ocupado_despues_de_la_baja(): void
    {
        // La fila no se borra, así que el índice único la sigue contando.
        $super = $this->superAdmin();
        $empleado = $this->empleado();

        $this->eliminar($super, $empleado)->assertSessionHas('exito');

        $this->actingAs($super)->post('/usuarios', [
            'name' => 'Otro', 'email' => $empleado->email,
            'password' => 'secret123', 'password_confirmation' => 'secret123',
            'rol' => User::ROL_EMPLEADO,
        ])->assertSessionHasErrors('email');
    }

    public function test_no_se_puede_dar_de_baja_dos_veces(): void
    {
        $super = $this->superAdmin();
        $empleado = $this->empleado();

        $this->eliminar($super, $empleado)->assertSessionHas('exito');

        // El binding de la ruta ya no la encuentra.
        $this->eliminar($super, $empleado)->assertNotFound();
    }

    // ── El historial sobrevive ───────────────────────────────────────────────

    public function test_la_factura_conserva_a_quien_atendio(): void
    {
        // Es el motivo por el que la baja es lógica: antes esta cuenta no se
        // podía eliminar justamente porque tenía cobros.
        $super = $this->superAdmin();
        $cajero = $this->empleado();
        $cliente = $this->crearUsuario();
        $cerveza = $this->crearCerveza(['stock' => 10]);

        $pedido = $this->postJson('/my_api/pedidos', [
            'items' => [['id' => $cerveza->id, 'cantidad' => 2]],
            'metodo_entrega' => 'retiro',
            'medio_pago' => 'local',
        ], $this->tokenDe($cliente))->assertCreated()->json('pedido');

        $this->app['auth']->forgetGuards();
        $this->postJson(
            "/my_api/mostrador/pedidos/{$pedido['id']}/cobrar",
            [],
            $this->tokenDe($cajero)
        )->assertCreated();
        $this->app['auth']->forgetGuards();

        $this->eliminar($super, $cajero->fresh())->assertSessionHas('exito');

        $this->assertDatabaseHas('facturas', ['cobrado_por' => $cajero->id]);

        // Y la relación sigue trayendo el nombre: la pantalla de cobros lo pide
        // con ->cobrador->name y sin withTrashed se caería.
        $factura = \App\Models\Factura::where('cobrado_por', $cajero->id)->first();
        $this->assertSame($cajero->name, $factura->cobrador->name);
    }

    public function test_el_pedido_de_un_cliente_dado_de_baja_sigue_teniendo_nombre(): void
    {
        $super = $this->superAdmin();
        $cliente = $this->crearUsuario(['name' => 'Cliente Historico']);
        $cerveza = $this->crearCerveza(['stock' => 10]);

        $pedido = $this->postJson('/my_api/pedidos', [
            'items' => [['id' => $cerveza->id, 'cantidad' => 1]],
            'metodo_entrega' => 'retiro',
            'medio_pago' => 'local',
        ], $this->tokenDe($cliente))->assertCreated()->json('pedido');

        $this->app['auth']->forgetGuards();
        $this->eliminar($super, $cliente)->assertSessionHas('exito');

        $this->assertSame(
            'Cliente Historico',
            \App\Models\Pedido::find($pedido['id'])->user->name
        );
    }

    // ── Lo que ofrece la pantalla ────────────────────────────────────────────

    public function test_la_pantalla_le_ofrece_el_boton_al_super_admin_y_no_al_admin_comun(): void
    {
        $super = $this->superAdmin();
        $admin = $this->admin(['name' => 'Jefe Comun']);
        $otroAdmin = $this->admin(['name' => 'Otro Jefe']);

        $this->actingAs($super)->get('/usuarios')->assertOk()
            ->assertSee('Eliminar a Otro Jefe');

        $this->actingAs($admin)->get('/usuarios')->assertOk()
            ->assertDontSee('Eliminar a Otro Jefe');
    }

    public function test_el_listado_nombra_al_super_admin_por_su_rol(): void
    {
        $super = $this->superAdmin();

        $this->actingAs($super)->get('/usuarios')->assertOk()
            ->assertSee('Super-Administrador');
    }
}
