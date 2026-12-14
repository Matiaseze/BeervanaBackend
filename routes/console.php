<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('push:enviar', function (\App\Services\EnviarPush $enviar) {
    $this->info('Entregas seleccionadas: '.$enviar->procesar());
});
 
// Radiografía de la cadena de push, para no tener que mirar las tablas a mano.
// No envía nada: solo lee y explica en qué estado quedó cada pieza.
Artisan::command('push:estado', function () {
    $linea = str_repeat('-', 66);
    $claves = ['public_key', 'private_key', 'subject', 'dispatch_secret', 'cron_secret'];
    $config = [];
    foreach ($claves as $clave) {
        $valor = config('webpush.'.$clave);
        $config[] = $clave.'='.(is_string($valor) && $valor !== '' ? 'OK' : 'FALTA');
    }
    $this->line('CONFIG   '.implode('  ', $config));
    if (!config('webpush.public_key') || !config('webpush.private_key') || !config('webpush.subject')) {
        $this->warn('  Sin esas tres, procesar() devuelve 0 sin tocar nada.');
        $this->warn('  Ojo: esto refleja el entorno donde corre el comando, no el de Vercel.');
        $this->warn('  Si abajo hay entregas ENVIADAS, el servidor las tiene bien igual.');
    }

    $ahora = now();
    $suscripciones = DB::table('push_suscripciones')->orderBy('id')->get();
    $this->line($linea);
    $this->line('SUSCRIPCIONES ('.$suscripciones->count().')');
    $reclamos = [];
    foreach ($suscripciones as $s) {
        $marcas = json_decode($s->canal_tienda ?? '{}', true) ?: [];
        $vigentes = array_keys(array_filter($marcas, fn ($t) => $t > $ahora->timestamp - 86400));
        $reclamos[$s->id] = $vigentes;
        $this->line(sprintf('  #%-3s user=%-4s cervezas=%-3s promos=%-3s creada=%s  %s',
            $s->id, $s->user_id, $s->cervezas ? 'si' : 'no', $s->promociones ? 'si' : 'no',
            $s->created_at, parse_url($s->endpoint, PHP_URL_HOST)));
        if ($vigentes) {
            $this->line('       ya mostradas en la tienda (se suprimen 24 h): '.implode(', ', $vigentes));
        }
    }

    $eventos = DB::table('push_eventos')->orderBy('id')->get()->keyBy('id');
    $this->line($linea);
    $this->line('EVENTOS ('.$eventos->count().')');
    foreach ($eventos as $e) {
        $creado = \Carbon\Carbon::parse($e->created_at);
        $this->line(sprintf('  #%-3s %-14s creado=%s (hace %ss)  procesado=%s',
            $e->id, $e->clave, $e->created_at, $creado->diffInSeconds($ahora),
            $e->procesado_en ? 'si' : 'NO'));
    }

    $entregas = DB::table('push_entregas')->orderBy('evento_id')->orderBy('suscripcion_id')->get();
    $this->line($linea);
    $this->line('ENTREGAS ('.$entregas->count().')');
    foreach ($entregas as $d) {
        $clave = $eventos[$d->evento_id]->clave ?? '?';
        if (!$d->terminada_en) {
            $edad = isset($eventos[$d->evento_id])
                ? \Carbon\Carbon::parse($eventos[$d->evento_id]->created_at)->diffInSeconds($ahora) : 0;
            $estado = $edad < 15
                ? 'ESPERANDO los 15 s del evento'
                : 'PENDIENTE, sale en la proxima corrida';
        } elseif ($d->intentos === 0) {
            $estado = in_array($clave, $reclamos[$d->suscripcion_id] ?? [], true)
                ? 'descartada: ya se mostro en la tienda'
                : 'descartada: no cumplia condiciones (stock, promo vencida, usuario bloqueado)';
        } else {
            $estado = $d->intentos >= 3 ? 'FALLO tras 3 intentos' : 'ENVIADA '.$d->terminada_en;
        }
        $this->line(sprintf('  ev=%-3s susc=%-3s intentos=%s  -> %s',
            $d->evento_id, $d->suscripcion_id, $d->intentos, $estado));
    }

    $listas = DB::table('push_entregas')->whereNull('terminada_en')
        ->whereIn('evento_id', DB::table('push_eventos')->select('id')
            ->where('created_at', '<=', $ahora->copy()->subSeconds(15)))->count();
    $this->line($linea);
    $this->line('LISTAS PARA ENVIAR AHORA: '.$listas);

    // Las dos trampas que hacen parecer que el push esta roto.
    $avisos = [];
    foreach ($suscripciones as $s) {
        $posteriores = $eventos->filter(fn ($e) => $e->created_at < $s->created_at)->count();
        if ($posteriores) {
            $avisos[] = sprintf('la suscripcion #%s nacio despues de %s evento(s): esos no le llegan nunca',
                $s->id, $posteriores);
        }
    }
    foreach ($suscripciones as $s) {
        if ($reclamos[$s->id]) {
            $avisos[] = sprintf('la suscripcion #%s tiene %s aviso(s) tomados por la tienda: cerra la pestana para probar',
                $s->id, count($reclamos[$s->id]));
        }
    }
    if ($avisos) {
        $this->line($linea);
        $this->line('AVISOS');
        foreach ($avisos as $a) {
            $this->warn('  - '.$a);
        }
    }
})->purpose('Muestra el estado completo de la cadena de notificaciones push');

\Illuminate\Support\Facades\Schedule::command('push:enviar')->everyMinute()->withoutOverlapping(5);
