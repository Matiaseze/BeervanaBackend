<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('trafico_diario', function (Blueprint $table) {
            $table->date('dia');
            $table->string('pagina', 12);
            $table->unsignedBigInteger('vistas')->default(0);
            $table->primary(['dia', 'pagina']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trafico_diario');
    }
};
