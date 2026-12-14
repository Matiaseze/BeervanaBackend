<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Baja definitiva de una cuenta, pero sin borrar la fila. El bloqueo
 * (bloqueado_en) corta el acceso y deja la cuenta a la vista para poder
 * revertirlo; esto, en cambio, la saca de todos los listados del panel.
 *
 * La fila sobrevive porque las facturas guardan quién atendió y los pedidos
 * a nombre de quién se hicieron: borrarla de verdad dejaría comprobantes de
 * ventas reales apuntando a la nada.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->softDeletes()->after('bloqueado_en');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });
    }
};
