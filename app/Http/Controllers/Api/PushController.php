<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\EnviarPush;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PushController extends Controller
{
    public function estado(Request $request)
    {
        $datos = $request->validate([
            'endpoint' => 'nullable|string|max:2048',
            'en_tienda' => 'sometimes|array|max:30',
            'en_tienda.*' => ['string', 'regex:/^(cerveza|promocion):[0-9]{1,19}$/D'],
        ]);
        $suscripcion = isset($datos['endpoint'])
            ? $this->suscripciones($request, $datos['endpoint'])->first(['cervezas', 'promociones'])
            : null;

        $externas = [];
        if ($suscripcion && !empty($datos['en_tienda'])) {
            // La misma fila se bloquea al enviar por Web Push. Un aviso ya enviado
            // no se presenta otra vez al volver del segundo plano.
            $externas = DB::transaction(function () use ($datos, $request) {
                $fila = $this->suscripciones($request, $datos['endpoint'])->lockForUpdate()->first();
                if (!$fila) return [];
                $claves = array_unique($datos['en_tienda']);
                $externas = DB::table('push_entregas as d')
                    ->join('push_eventos as e', 'e.id', '=', 'd.evento_id')
                    ->where('d.suscripcion_id', $fila->id)->whereIn('e.clave', $claves)
                    ->where('d.intentos', '>', 0)->whereNotNull('d.terminada_en')
                    ->pluck('e.clave')->all();
                $ahora = time();
                $marcas = array_filter(json_decode($fila->canal_tienda ?? '{}', true),
                    fn ($fecha) => $fecha > $ahora - 86400);
                foreach (array_diff($claves, $externas) as $clave) {
                    $marcas[$clave] = $ahora;
                }
                DB::table('push_suscripciones')->where('id', $fila->id)
                    ->update(['canal_tienda' => json_encode(array_slice($marcas, -300, null, true), JSON_THROW_ON_ERROR)]);
                return $externas;
            });
        }

        return response()->json([
            'externas' => $externas,
            'clave_publica' => config('webpush.private_key') && config('webpush.subject') ? config('webpush.public_key') : null,
            'preferencias' => $suscripcion ? [
                'cervezas' => (bool) $suscripcion->cervezas,
                'promociones' => (bool) $suscripcion->promociones,
            ] : null,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function guardar(Request $request)
    {
        abort_unless(config('webpush.public_key') && config('webpush.private_key') && config('webpush.subject'), 503);
        $datos = $request->validate([
            'endpoint' => 'required|string|url:https|max:2048',
            'p256dh' => ['required', 'regex:/^B[A-Za-z0-9_-]{86}$/D'],
            'auth' => ['required', 'regex:/^[A-Za-z0-9_-]{22}$/D'],
            'cervezas' => 'required|boolean',
            'promociones' => 'required|boolean',
        ]);

        if (!EnviarPush::endpointAdmitido($datos['endpoint'])) {
            throw ValidationException::withMessages(['endpoint' => 'Este servicio de notificaciones no está disponible.']);
        }

        $datos['novedades'] = $datos['cervezas'] && $datos['promociones'];
        $datos['compras'] = false;
        $ahora = now();
        $identificador = hash('sha256', $datos['endpoint']);
        DB::transaction(function () use ($request, $datos, $identificador, $ahora) {
            DB::table('push_suscripciones')->insertOrIgnore($datos + [
                'identificador' => $identificador, 'user_id' => $request->user()->id,
                'created_at' => $ahora, 'updated_at' => $ahora,
            ]);
            $fila = DB::table('push_suscripciones')->where('identificador', $identificador)->lockForUpdate()->first();
            if (!hash_equals($fila->auth, $datos['auth']) || !hash_equals($fila->p256dh, $datos['p256dh'])) {
                throw ValidationException::withMessages(['endpoint' => 'Renová la suscripción de este navegador.']);
            }
            $cambioCuenta = (int) $fila->user_id !== (int) $request->user()->id;
            if ($cambioCuenta) {
                DB::table('push_entregas')->where('suscripcion_id', $fila->id)->delete();
            }
            DB::table('push_suscripciones')->where('id', $fila->id)->update([
                'user_id' => $request->user()->id, 'cervezas' => $datos['cervezas'],
                'promociones' => $datos['promociones'], 'updated_at' => $ahora,
                'novedades' => $datos['novedades'], 'compras' => false,
                'canal_tienda' => $cambioCuenta ? null : $fila->canal_tienda,
                'created_at' => $cambioCuenta ? $ahora : $fila->created_at,
            ]);
        });

        return response()->noContent();
    }

    public function borrar(Request $request)
    {
        $datos = $request->validate(['endpoint' => 'required|string|max:2048']);
        $this->suscripciones($request, $datos['endpoint'])->delete();

        return response()->noContent();
    }

    public function enviar(Request $request, EnviarPush $enviar)
    {
        // Dos secretos sirven y hacen lo mismo: CRON_SECRET es el que Vercel
        // manda solo a los path targets de una Schedule, y el dispatch_secret
        // queda para dispararlo a mano. Los dos se comparan siempre, sin cortar
        // en el primero que da, para no delatar cuál fue el que coincidió.
        $token = $request->bearerToken() ?? '';
        $autorizado = false;
        foreach ([config('webpush.dispatch_secret'), config('webpush.cron_secret')] as $secreto) {
            if (is_string($secreto) && strlen($secreto) >= 32 && hash_equals($secreto, $token)) {
                $autorizado = true;
            }
        }
        abort_unless($autorizado, 403);

        return response()->json(['intentos' => $enviar->procesar()]);
    }

    private function suscripciones(Request $request, string $endpoint)
    {
        return DB::table('push_suscripciones')->where('user_id', $request->user()->id)
            ->where('identificador', hash('sha256', $endpoint));
    }
}
