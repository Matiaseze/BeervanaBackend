<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Marca al administrador cuyo rol nadie puede tocar. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('super_admin')->default(false)->after('rol');
        });

        $marcado = DB::table('users')->where('email', 'admin@beervana.com')->update(['super_admin' => true]);

        // Si esa cuenta no existe (base nueva o con otros datos), se marca al
        // admin más antiguo para no dejar el sistema sin cuenta protegida.
        if ($marcado === 0) {
            $primerAdmin = DB::table('users')->where('rol', 'admin')->orderBy('id')->first();

            if ($primerAdmin) {
                DB::table('users')->where('id', $primerAdmin->id)->update(['super_admin' => true]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('super_admin');
        });
    }
};
