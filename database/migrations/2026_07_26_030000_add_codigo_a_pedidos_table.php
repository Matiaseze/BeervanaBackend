<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Código corto para identificar el pedido en el mostrador. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            $table->string('codigo', 12)->nullable()->unique()->after('id');
        });

        // Los pedidos que ya existen también necesitan uno
        foreach (DB::table('pedidos')->whereNull('codigo')->pluck('id') as $id) {
            DB::table('pedidos')->where('id', $id)->update([
                'codigo' => \App\Models\Pedido::generarCodigo(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            $table->dropUnique(['codigo']);
            $table->dropColumn('codigo');
        });
    }
};
