<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('promociones', function (Blueprint $t) {
            $t->json('detalle_cervezas')->nullable();
            $t->unsignedInteger('periodo')->default(1);
            $t->dateTime('renovada_en')->nullable();
        });
        // Antes ambos campos eran true por defecto. No suponer consentimiento.
        Schema::table('preferencias_campana', function (Blueprint $t) {
            $t->boolean('internas_confirmadas')->default(false);
        });
        DB::table('promociones')->select('id')->chunkById(100, function ($filas) {
            $productos = DB::table('cervezas as c')->leftJoin('marcas as m', 'm.id', '=', 'c.marca_id')
                ->whereIn('c.promocion_id', $filas->pluck('id'))->orderBy('c.nombre')
                ->get(['c.promocion_id', 'c.nombre', 'm.nombre as marca'])->groupBy('promocion_id');
            foreach ($productos as $id => $grupo) {
                $nombres = $grupo->map(fn ($c) => ($c->marca ? $c->marca.' · ' : '').$c->nombre)->values();
                DB::table('promociones')->where('id', $id)->whereNull('detalle_cervezas')
                    ->update(['detalle_cervezas' => $nombres->toJson()]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('preferencias_campana', fn (Blueprint $t) => $t->dropColumn('internas_confirmadas'));
        Schema::table('promociones', fn (Blueprint $t) => $t->dropColumn(['detalle_cervezas', 'periodo', 'renovada_en']));
    }
};
