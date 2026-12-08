<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * El costo del envío era una constante en el código: cambiarlo obligaba a
 * editar el repositorio y volver a desplegar. Acá queda guardado para que el
 * administrador lo edite desde el panel.
 *
 * La tabla es clave/valor y no una columna por opción para que la próxima
 * configuración sea una fila nueva y no otra migración.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('configuraciones', function (Blueprint $table) {
            $table->string('clave', 64)->primary();
            $table->string('valor');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('configuraciones');
    }
};
