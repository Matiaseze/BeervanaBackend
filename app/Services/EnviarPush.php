<?php

namespace App\Services;

use App\Models\User;
use App\Models\Cerveza;
use Illuminate\Support\Facades\DB;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

class EnviarPush
{
    // Segundos que se le dan a la pestaña abierta para reclamar el aviso por el
    // canal interno antes de mandarlo como push. Lo usan el filtro de entregas
    // y, al revés, el registro de promociones.
    public const GRACIA_SEGUNDOS = 15;

    public static function endpointAdmitido(string $url): bool
    {
        $partes = parse_url($url);
        if (!$partes || ($partes['scheme'] ?? '') !== 'https' || empty($partes['path'])
            || isset($partes['user']) || isset($partes['pass']) || isset($partes['fragment'])
            || ($partes['port'] ?? 443) !== 443) {
            return false;
        }

        $host = strtolower($partes['host'] ?? '');
        return in_array($host, ['fcm.googleapis.com', 'updates.push.services.mozilla.com', 'web.push.apple.com'], true)
            || (bool) preg_match('/^[a-z0-9-]+\.push\.apple\.com$/D', $host);
    }

    public static function clavePromocion(object $promo): string
    {
        return "promocion:$promo->id".($promo->periodo > 1 ? ":$promo->periodo" : '');
    }

    private static function categoria(string $clave): ?string
    {
        if (preg_match('/^cerveza:[0-9]+$/D', $clave)) return 'cervezas';
        if (preg_match('/^promocion:[0-9]+(?::[0-9]+)?$/D', $clave)) return 'promociones';
        return null;
    }

    public static function registrar(string $clave, string $tipo, ?int $usuario, array $contenido,
        ?\DateTimeInterface $creadoEn = null): void
    {
        $tipo = self::categoria($clave);
        if (!$tipo || $usuario !== null) return;
        DB::table('push_eventos')->insertOrIgnore([
            'clave' => $clave, 'tipo' => $tipo, 'user_id' => $usuario,
            'contenido' => json_encode($contenido, JSON_THROW_ON_ERROR),
            'created_at' => $creadoEn ?? now(),
        ]);
    }

    public function procesar(): int
    {
        if (!config('webpush.public_key') || !config('webpush.private_key') || !config('webpush.subject')) {
            return 0;
        }

        $webPush = new WebPush(['VAPID' => [
            'subject' => config('webpush.subject'), 'publicKey' => config('webpush.public_key'),
            'privateKey' => config('webpush.private_key'),
        ]], [], 4, ['allow_redirects' => false]);

        $this->programarPromociones();
        $this->prepararEntregas();

        $pendientes = DB::table('push_entregas')->whereNull('terminada_en')
            // Dar tiempo a la pestaña activa para reclamar el aviso antes del push.
            ->whereIn('evento_id', DB::table('push_eventos')->select('id')
                ->where('created_at', '<=', now()->subSeconds(self::GRACIA_SEGUNDOS)))
            ->orderBy('intentos')->orderBy('evento_id')->orderBy('suscripcion_id')->limit(8)->get();
        foreach ($pendientes as $pendiente) {
            DB::transaction(fn () => $this->entregar($webPush, $pendiente));
        }

        return $pendientes->count();
    }

    private function programarPromociones(): void
    {
        DB::transaction(function () {
            $promociones = DB::table('promociones')->where('habilitada', true)->whereNull('avisada_en')
                ->whereIn('id', Cerveza::disponibles()->select('promocion_id')->whereNotNull('promocion_id'))
                ->where('desde', '<=', now())->where('hasta', '>', now())->orderBy('id')->limit(20)->lockForUpdate()->get();
            foreach ($promociones as $promo) {
                // El alta efectiva define qué suscripciones existían y cuándo termina la espera.
                $inicio = \Illuminate\Support\Carbon::parse(max($promo->desde, $promo->renovada_en ?? $promo->created_at ?? $promo->desde));
                $renovada = $promo->periodo > 1;
                self::registrar(self::clavePromocion($promo), 'novedades', null, [
                    'titulo' => $renovada ? "¡Volvió $promo->nombre!" : "Nueva promoción · $promo->nombre",
                    'texto' => "Aprovechá un $promo->porcentaje% de descuento en cervezas seleccionadas.",
                    'ruta' => "/productos?promocion=$promo->id",
                ], $inicio);
                DB::table('promociones')->where('id', $promo->id)->update(['avisada_en' => now()]);
            }
        });
    }

    private function prepararEntregas(): void
    {
        DB::transaction(function () {
            $eventos = DB::table('push_eventos')->whereNull('procesado_en')->orderBy('id')->limit(20)->lockForUpdate()->get();
            foreach ($eventos as $evento) {
                $tipo = self::categoria($evento->clave);
                if ($tipo && $evento->user_id === null && now()->subDay()->lt($evento->created_at)) {
                    $suscripciones = DB::table('push_suscripciones')
                        ->where($tipo, true)->where('created_at', '<=', $evento->created_at)
                        ->when($evento->user_id !== null, fn ($query) => $query->where('user_id', $evento->user_id))
                        ->selectRaw('? as evento_id, id as suscripcion_id', [$evento->id]);
                    DB::table('push_entregas')->insertUsing(['evento_id', 'suscripcion_id'], $suscripciones);
                }
                DB::table('push_eventos')->where('id', $evento->id)->update(['procesado_en' => now()]);
            }
        });
    }

    private function entregar(WebPush $webPush, object $pendiente): void
    {
        $suscripcion = DB::table('push_suscripciones')->lockForUpdate()->find($pendiente->suscripcion_id);
        if (!$suscripcion) {
            return;
        }
        $entrega = DB::table('push_entregas')->where('evento_id', $pendiente->evento_id)
            ->where('suscripcion_id', $pendiente->suscripcion_id);
        $fila = (clone $entrega)->lockForUpdate()->first();
        if (!$fila || $fila->terminada_en) {
            return;
        }

        $evento = DB::table('push_eventos')->find($pendiente->evento_id);
        $identidad = ['user_id' => $suscripcion->user_id, 'clave' => $evento->clave];
        if (DB::table('estado_novedades')->where($identidad)->whereNotNull('toast_en')->exists()) {
            $entrega->update(['terminada_en' => now()]);
            return;
        }
        $internas = json_decode($suscripcion->canal_tienda ?? '{}', true);
        if (isset($internas[$evento->clave]) && $internas[$evento->clave] > time() - 86400) {
            $entrega->update(['terminada_en' => now()]);
            return;
        }
        $usuario = User::find($suscripcion->user_id);
        $tipo = self::categoria($evento->clave);
        $permitida = $tipo && $evento->user_id === null && $usuario && !$usuario->estaBloqueado() && $suscripcion->{$tipo}
            && ($evento->user_id === null || (int) $evento->user_id === (int) $usuario->id)
            && now()->subDay()->lt($evento->created_at) && self::endpointAdmitido($suscripcion->endpoint);
        if ($permitida && $tipo === 'cervezas') {
            $permitida = Cerveza::disponibles()->whereKey(substr($evento->clave, 8))->exists();
        }
        if ($permitida && $tipo === 'promociones') {
            $partes = explode(':', $evento->clave);
            $permitida = DB::table('promociones')->where('id', $partes[1])->where('periodo', $partes[2] ?? 1)
                ->where('habilitada', true)->where('desde', '<=', now())->where('hasta', '>', now())->exists()
                && Cerveza::disponibles()->where('promocion_id', $partes[1])->exists();
        }
        if (!$permitida) {
            $entrega->update(['terminada_en' => now()]);
            return;
        }

        try {
            $contenido = json_decode($evento->contenido, true, flags: JSON_THROW_ON_ERROR) + [
                'id' => implode(':', array_slice(explode(':', $evento->clave), 0, 2)),
                'evento' => $evento->clave,
            ];
            $informe = $webPush->sendOneNotification(Subscription::create([
                'endpoint' => $suscripcion->endpoint,
                'keys' => ['p256dh' => $suscripcion->p256dh, 'auth' => $suscripcion->auth],
                'contentEncoding' => 'aes128gcm',
            ]), json_encode($contenido, JSON_THROW_ON_ERROR), ['TTL' => 300]);
            if ($informe->isSubscriptionExpired()) {
                DB::table('push_suscripciones')->where('id', $suscripcion->id)->delete();
                return;
            }
            $exito = $informe->isSuccess();
        } catch (\Exception) {
            $exito = false;
        }

        if ($exito) {
            DB::table('estado_novedades')->upsert([$identidad + ['push_en' => now()]],
                ['user_id','clave'], ['push_en']);
        }
        $intentos = $fila->intentos + 1;
        $entrega->update([
            'intentos' => $intentos,
            'terminada_en' => $exito || $intentos >= 3 ? now() : null,
        ]);
    }
}
