<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\AvisoDePagoController;
use App\Http\Controllers\Api\FacturaController;
use App\Http\Controllers\Api\CarritoController;
use App\Http\Controllers\Api\CervezaController;
use App\Http\Controllers\Api\MarcaController;
use App\Http\Controllers\Api\EstiloController;
use App\Http\Controllers\Api\ConfiguracionController;
use App\Http\Controllers\Api\PedidoController;
use App\Http\Controllers\Api\PagoMercadoPagoController;
use App\Http\Controllers\WebhookMercadoPagoController;



// Va sin auth porque quien llama es Mercado Pago, no una persona.
Route::post('/webhooks/mercadopago', WebhookMercadoPagoController::class);

Route::post('/tareas/push', [\App\Http\Controllers\Api\PushController::class, 'enviar'])->middleware('throttle:20,1');

Route::post('/trafico', \App\Http\Controllers\Api\TraficoController::class)
    ->middleware(['throttle:60,1']);

// Auth
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/auth/google', [AuthController::class, 'google']);

//para filtros
Route::get('/marcas', [MarcaController::class, 'index']);
Route::get('/estilos', [EstiloController::class, 'index']);

// Costo del envío, para que el carrito no lo tenga hardcodeado
Route::get('/costo-envio', [ConfiguracionController::class, 'envio']);
Route::get('/home', \App\Http\Controllers\Api\HomeController::class);

Route::get('/cervezas', [CervezaController::class, 'index']);
Route::get('/cervezas/{id}', [CervezaController::class, 'show'])->whereNumber('id');
// Rutas protegidas
// no.bloqueado va acá y no en cada ruta: una cuenta bloqueada no tiene que
// poder hacer nada, ni comprar ni mirar su carrito.
Route::middleware(['auth:sanctum', 'no.bloqueado'])->group(function () {
    Route::post('/push/estado', [\App\Http\Controllers\Api\PushController::class, 'estado']);
    Route::put('/push/suscripcion', [\App\Http\Controllers\Api\PushController::class, 'guardar'])->middleware('throttle:20,1');
    Route::delete('/push/suscripcion', [\App\Http\Controllers\Api\PushController::class, 'borrar']);

    Route::get('/mis-datos', function (Request $request) {
        return response()->json($request->user()->only(['name', 'email']))
            ->header('Cache-Control', 'private, no-store');
    });

    Route::get('/avisos-de-pago', [AvisoDePagoController::class, 'index']);
    Route::patch('/avisos-de-pago/novedades', [AvisoDePagoController::class, 'registrarNovedades']);
    Route::patch('/avisos-de-pago/visto', [AvisoDePagoController::class, 'visto']);
    Route::put('/avisos-de-pago/preferencias', [AvisoDePagoController::class, 'guardar']);
    Route::patch('/avisos-de-pago/{id}/leer', [AvisoDePagoController::class, 'leer'])->whereNumber('id');


    // 📦 Carrito de compras (usuario común)
    
    Route::get('/carrito', [CarritoController::class, 'ver']);
    Route::post('/carrito/agregar', [CarritoController::class, 'agregar']);
    Route::delete('/carrito/quitar/{cerveza}', [CarritoController::class, 'quitar']);
    // Pedidos: al elegir un medio de pago se reserva el stock.
    Route::get('/pedidos', [PedidoController::class, 'index']);
    // {codigo} y no {id}: el id es secuencial y se puede recorrer a mano
    Route::get('/pedidos/{codigo}', [PedidoController::class, 'show']);
    Route::post('/pedidos', [PedidoController::class, 'store']);
    Route::post('/pedidos/{codigo}/cancelar', [PedidoController::class, 'cancelar']);
    // El cliente avisa que va a pagarlo en el local. No cobra nada.
    Route::post('/pedidos/{codigo}/confirmar', [PedidoController::class, 'confirmar']);

    // 💳 Pago online. {codigo} y no {id}, igual que el resto: el id es
    // secuencial y se puede recorrer a mano.
    Route::post('/pedidos/{codigo}/mercadopago', [PagoMercadoPagoController::class, 'crear']);
    Route::get('/pedidos/{codigo}/pago', [PagoMercadoPagoController::class, 'estado']);

    // 💵 Mostrador: el cobro es presencial, así que registrarlo es acción del
    // personal. Si el cliente pudiera llamarlo, marcaría su propio pedido como
    // pagado y se llevaría la mercadería sin pagar. El control de is_admin está
    // dentro del controlador para responder 403 en JSON.
    Route::get('/mostrador/pedido', [PedidoController::class, 'buscarPorCodigo']);
    Route::post('/mostrador/pedidos/{id}/cobrar', [PedidoController::class, 'pagar']);

    // Historial de compras: solo ventas concretadas
    Route::get('/facturas', [FacturaController::class, 'index']);
    Route::get('/facturas/{id}', [FacturaController::class, 'show']);
    Route::post('/carrito/sincronizar', [CarritoController::class, 'sincronizar']);
    Route::post('/carrito/limpiar', [CarritoController::class, 'vaciar']);
    
    Route::post('/logout', [AuthController::class, 'logout']);
});
