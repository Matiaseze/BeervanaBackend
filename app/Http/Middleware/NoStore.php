<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
class NoStore
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);
        // Solo compartir respuestas públicas de lectura del catálogo.
        if ($request->isMethodSafe() && $response->isSuccessful()
            && $request->is('my_api/home', 'my_api/cervezas', 'my_api/marcas', 'my_api/estilos')
            && $response->headers->hasCacheControlDirective('public')
            && !$response->headers->getCookies()) {
            return $response;
        }

        $response->headers->set('Cache-Control', 'private, no-store');
        return $response;
    }
}
