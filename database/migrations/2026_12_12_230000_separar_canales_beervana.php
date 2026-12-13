<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('push_suscripciones', function (Blueprint $t) {
            $t->boolean('cervezas')->default(false);
            $t->boolean('promociones')->default(false);
        });
        DB::table('push_suscripciones')->where('novedades', true)
            ->update(['cervezas' => true, 'promociones' => true]);

        // Las preferencias de la campana son de la cuenta, independientes de Web Push.
        Schema::create('preferencias_campana', function (Blueprint $t) {
            $t->foreignId('user_id')->primary()->constrained('users')->cascadeOnDelete();
            $t->boolean('pedidos')->default(true);
            $t->boolean('pagos')->default(true);
        });
        Schema::create('avisos_de_pedido', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('pedido_id')->unique()->constrained('pedidos')->cascadeOnDelete();
            $t->timestamp('created_at');
            $t->timestamp('leido_en')->nullable();
            $t->index(['user_id','leido_en','created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('avisos_de_pedido');
        Schema::dropIfExists('preferencias_campana');
        Schema::table('push_suscripciones', fn (Blueprint $t) => $t->dropColumn(['cervezas','promociones']));
    }
};
