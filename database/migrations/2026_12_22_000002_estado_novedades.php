<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('estado_novedades', function (Blueprint $t) {
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->string('clave', 64);
            $t->primary(['user_id', 'clave']);
            $t->timestamp('vista_en')->nullable();
            $t->timestamp('toast_en')->nullable();
            $t->timestamp('push_en')->nullable();
        });
        // En v2 un tercer intento terminado podía ser un fallo. Solo importar éxitos inequívocos.
        DB::table('estado_novedades')->insertUsing(['user_id','clave','push_en'],
            DB::table('push_entregas as d')->join('push_eventos as e','e.id','=','d.evento_id')
                ->join('push_suscripciones as s','s.id','=','d.suscripcion_id')
                ->whereBetween('d.intentos',[1,2])->whereNotNull('d.terminada_en')
                ->where('e.created_at','>',now()->subDay())
                ->groupBy('s.user_id','e.clave')->selectRaw('s.user_id, e.clave, MAX(d.terminada_en)'));
    }

    public function down(): void
    {
        Schema::dropIfExists('estado_novedades');
    }
};
