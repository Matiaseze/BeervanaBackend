<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\MarcaController;
use App\Http\Controllers\TipoFermentacionController;
use App\Http\Controllers\EstiloController;
use App\Http\Controllers\CervezaController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DestacadasHomeController;
use App\Http\Controllers\Admin\MostradorController;
use App\Http\Controllers\Admin\CobroMercadoPagoController;
use App\Http\Controllers\Admin\MisCobrosTotalesController;
use App\Http\Controllers\Admin\UsuarioController;
use App\Http\Controllers\Admin\PerfilController;
use App\Http\Controllers\Admin\ConfiguracionController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Middleware\AdminMiddleware;
use App\Http\Controllers\CheckoutSimuladoController;

/*
|--------------------------------------------------------------------------
| Rutas de autenticación
|--------------------------------------------------------------------------
|
| El registro esta desactivado temporalmente. Login permanece accesible desde la URL.
| Si se desea bloquear el acceso real, sobreescribir LoginController.
|
*/

Auth::routes(['register' => false]);

// Rutas de login (opcional, si se sobreescribe el controlador)

/* Route::get('login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('login', [LoginController::class, 'login']);
 */

/*
|--------------------------------------------------------------------------
| Ruta de raíz
|--------------------------------------------------------------------------
|
| Cuando se accede a la raíz del sitio, se redirige al dashboard sin requerir autenticación.
|
*/
Route::get('/', function () {
    return redirect('/login');
});

/*
|--------------------------------------------------------------------------
| Rutas protegidas por autenticación
|--------------------------------------------------------------------------
|
| Este bloque puede reactivarse cuando se quiera requerir login nuevamente.
|
*/

// El mostrador lo usa quien atiende: empleados y admins. No exige ser admin
// porque cobrar no requiere poder editar el catálogo.
Route::middleware(['auth', 'personal'])->group(function () {
    Route::get('/mostrador', [MostradorController::class, 'index'])->name('mostrador.index');
    Route::post('/mostrador/pedidos/{id}/cobrar', [MostradorController::class, 'cobrar'])->name('mostrador.cobrar');
    Route::get('/mis-cobros', [MisCobrosTotalesController::class, 'index'])->name('mis-cobros.index');

    // Cobro por Mercado Pago generado en la caja: el cajero lo dispara, el
    // cliente escanea el QR con el celular y paga ahí mismo. Va en 'personal'
    // y no en 'admin' porque cobrar es justamente lo que hace un empleado.
    Route::post('/mostrador/pedidos/{id}/mercadopago', [CobroMercadoPagoController::class, 'crear'])
        ->name('mostrador.mp.crear');
    Route::get('/mostrador/mercadopago/{pago}', [CobroMercadoPagoController::class, 'esperar'])
        ->name('mostrador.mp.esperar');
    Route::get('/mostrador/mercadopago/{pago}/estado', [CobroMercadoPagoController::class, 'estado'])
        ->name('mostrador.mp.estado');
    Route::post('/mostrador/mercadopago/{pago}/cancelar', [CobroMercadoPagoController::class, 'cancelar'])
        ->name('mostrador.mp.cancelar');

    // Los datos propios: no exige ser admin porque un empleado tiene que poder
    // cambiarse la contraseña sin pedirle permiso a nadie.
    Route::get('/perfil', [PerfilController::class, 'edit'])->name('perfil.edit');
    Route::put('/perfil', [PerfilController::class, 'update'])->name('perfil.update');
});

Route::middleware(['auth', 'admin'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('admin.dashboard');

    Route::get('/administracion/novedades', [\App\Http\Controllers\Admin\NovedadesController::class, 'index'])
        ->name('admin.novedades.index');
    Route::post('/administracion/novedades/{tipo}/{pedido}/leer', [\App\Http\Controllers\Admin\NovedadesController::class, 'leer'])
        ->whereIn('tipo', ['pedido', 'pedido_pendiente', 'acreditado', 'revision'])->whereNumber('pedido')->name('admin.novedades.leer');

    // El costo del envío lo fija el negocio, no quien atiende: va en 'admin'
    // y no en 'personal' porque un empleado cobra pero no cambia precios.
    Route::get('/administracion/envio', [ConfiguracionController::class, 'edit'])->name('admin.envio.edit');
    Route::put('/administracion/envio', [ConfiguracionController::class, 'update'])->name('admin.envio.update');

    // Manejar roles es cosa de administradores: va en el grupo 'admin' y no
    // en 'personal', porque un empleado cobra pero no reparte permisos.
    Route::get('/usuarios', [UsuarioController::class, 'index'])->name('usuarios.index');
    Route::post('/usuarios', [UsuarioController::class, 'store'])->name('usuarios.store');
    Route::put('/usuarios/{usuario}', [UsuarioController::class, 'update'])->name('usuarios.update');
    Route::patch('/usuarios/{usuario}/rol', [UsuarioController::class, 'cambiarRol'])->name('usuarios.rol');
    Route::post('/usuarios/{usuario}/bloquear', [UsuarioController::class, 'bloquear'])->name('usuarios.bloquear');
    Route::post('/usuarios/{usuario}/desbloquear', [UsuarioController::class, 'desbloquear'])->name('usuarios.desbloquear');
    Route::delete('/usuarios/{usuario}', [UsuarioController::class, 'destroy'])->name('usuarios.destroy');
    Route::resource('marcas', MarcaController::class);
    Route::resource('tipo-fermentaciones', TipoFermentacionController::class)
        ->parameters(['tipo-fermentaciones' => 'tipoFermentacion']);
    Route::resource('estilos', EstiloController::class);
    Route::controller(\App\Http\Controllers\Admin\PromocionController::class)->prefix('promociones')->name('promociones.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/nueva', 'editar')->name('nueva');
        Route::post('/', 'guardar')->name('guardar');
        Route::get('/{id}/editar', 'editar')->whereNumber('id')->name('editar');
        Route::put('/{id}', 'guardar')->whereNumber('id')->name('actualizar');
        Route::patch('/anteriores/{id}', 'desactivarAnterior')->whereNumber('id')->name('desactivar-anterior');
        Route::delete('/{id}', 'eliminar')->whereNumber('id')->name('eliminar');
        Route::patch('/{id}/desactivar', 'desactivar')->whereNumber('id')->name('desactivar');
    });
    Route::get('cervezas/destacadas', [DestacadasHomeController::class, 'index'])->name('cervezas.destacadas.index');
    Route::put('cervezas/destacadas', [DestacadasHomeController::class, 'update'])->name('cervezas.destacadas.update');
    Route::resource('cervezas', CervezaController::class)->parameters([
        'cervezas' => 'cerveza',
    ]);
});

/*
|--------------------------------------------------------------------------
| Checkout simulado
|--------------------------------------------------------------------------
|
| Reemplaza la pantalla de Mercado Pago cuando MERCADOPAGO_MODO=simulado.
| Va sin login porque el checkout real tampoco lo tiene: al cliente se le pasa
| un link o un QR y paga, sin cuenta en Beervana. Las dos rutas responden 404
| si el modo no es simulado, así que en producción no existen.
|
*/
Route::get('/checkout-simulado/{codigo}', [CheckoutSimuladoController::class, 'mostrar'])
    ->name('checkout.simulado');
Route::post('/checkout-simulado/{codigo}', [CheckoutSimuladoController::class, 'resolver'])
    ->name('checkout.simulado.resolver');
