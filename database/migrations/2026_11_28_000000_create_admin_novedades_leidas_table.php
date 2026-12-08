<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_novedades_leidas', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('pedido_id')->constrained('pedidos')->cascadeOnDelete();
            $table->string('tipo', 16);
            $table->primary(['user_id', 'pedido_id', 'tipo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_novedades_leidas');
    }
};
