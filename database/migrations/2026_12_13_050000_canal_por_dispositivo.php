<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Compatible también con la entrega que todavía no tenía toasts de catálogo.
        foreach (['toast_cervezas','toast_promociones'] as $campo) {
            if (!Schema::hasColumn('preferencias_campana', $campo)) {
                Schema::table('preferencias_campana', fn (Blueprint $t) => $t->boolean($campo)->default(true));
            }
        }
        Schema::table('push_suscripciones', fn (Blueprint $t) => $t->json('canal_tienda')->nullable());
    }

    public function down(): void
    {
        Schema::table('push_suscripciones', fn (Blueprint $t) => $t->dropColumn('canal_tienda'));
        // Las preferencias se conservan porque pueden existir antes de esta migración.
    }
};
