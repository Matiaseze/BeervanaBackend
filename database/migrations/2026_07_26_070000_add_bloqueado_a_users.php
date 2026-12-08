<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Baja lógica de una cuenta. A un cliente no se lo borra: sus pedidos y
 * facturas son comprobantes de ventas reales y tienen que sobrevivir.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('bloqueado_en')->nullable()->after('super_admin');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('bloqueado_en');
        });
    }
};
