<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('promociones', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 100);
            $table->unsignedSmallInteger('porcentaje');
            $table->dateTime('desde');
            $table->dateTime('hasta');
            $table->boolean('habilitada')->default(true);
            $table->timestamp('avisada_en')->nullable();
            $table->timestamps();
        });
        Schema::table('cervezas', function (Blueprint $table) {
            $table->foreignId('promocion_id')->nullable()->constrained('promociones');
            $table->unsignedSmallInteger('oferta_porcentaje')->nullable();
        });
        Schema::create('push_suscripciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('identificador', 64)->unique();
            $table->text('endpoint');
            $table->string('p256dh', 90);
            $table->string('auth', 24);
            $table->boolean('novedades');
            $table->boolean('compras');
            $table->timestamps();
        });
        Schema::create('push_eventos', function (Blueprint $table) {
            $table->id();
            $table->string('clave')->unique();
            $table->string('tipo');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->json('contenido');
            $table->timestamp('created_at');
            $table->timestamp('procesado_en')->nullable()->index();
        });
        Schema::create('push_entregas', function (Blueprint $table) {
            $table->foreignId('evento_id')->constrained('push_eventos')->cascadeOnDelete();
            $table->foreignId('suscripcion_id')->constrained('push_suscripciones')->cascadeOnDelete();
            $table->unsignedSmallInteger('intentos')->default(0);
            $table->timestamp('terminada_en')->nullable();
            $table->primary(['evento_id', 'suscripcion_id']);
            $table->index(['terminada_en', 'intentos', 'evento_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('push_entregas');
        Schema::dropIfExists('push_eventos');
        Schema::dropIfExists('push_suscripciones');
        DB::table('cervezas')->whereNotNull('promocion_id')->update(['oferta_desde' => null, 'oferta_hasta' => null]);
        Schema::table('cervezas', function (Blueprint $table) {
            $table->dropConstrainedForeignId('promocion_id');
            $table->dropColumn('oferta_porcentaje');
        });
        Schema::dropIfExists('promociones');
    }
};
