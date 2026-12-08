<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cerveza;
use App\Services\DestacadasHome;

class HomeController extends Controller
{
    public function __invoke(DestacadasHome $seleccion)
    {
        $destacados = $seleccion->publicadas(Cerveza::with('marca', 'estilo'))->get();

        $ofertas = Cerveza::with('marca', 'estilo')->disponibles()->enOferta()
            ->orderBy('oferta_hasta')->orderBy('cervezas.id')->limit(12)->get();

        // Endpoint público: solo datos del catálogo, nunca pedidos o clientes.
        $publicar = fn (Cerveza $cerveza) => $cerveza->only([
            'id', 'nombre', 'descripcion', 'imagen', 'precio', 'precio_final',
            'oferta_activa', 'descuento_porcentaje', 'oferta_hasta',
            'disponible', 'capacidad', 'tipo_envase', 'marca', 'estilo', 'destacado',
        ]);

        return response()->json([
            'destacados' => $destacados->map($publicar),
            'ofertas' => $ofertas->map($publicar),
        ])->header('Cache-Control', 'no-store');
    }
}
