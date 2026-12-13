<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('push:enviar', function (\App\Services\EnviarPush $enviar) {
    $this->info('Entregas seleccionadas: '.$enviar->procesar());
});
 
\Illuminate\Support\Facades\Schedule::command('push:enviar')->everyMinute()->withoutOverlapping(5);
