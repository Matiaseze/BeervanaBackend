<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cervezas', function (Blueprint $table) {
            $table->boolean('destacado')->default(false);
            $table->unsignedInteger('orden_destacado')->default(0);
            $table->decimal('precio_oferta', 10, 2)->nullable();
            $table->timestamp('oferta_desde')->nullable();
            $table->timestamp('oferta_hasta')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('cervezas', function (Blueprint $table) {
            $table->dropColumn(['destacado', 'orden_destacado', 'precio_oferta', 'oferta_desde', 'oferta_hasta']);
        });
    }
};
