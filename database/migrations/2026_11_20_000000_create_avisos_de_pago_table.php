<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('avisos_de_pago', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('pedido_id')->unique()->constrained('pedidos')->cascadeOnDelete();
            $table->foreignId('factura_id')->constrained('facturas')->cascadeOnDelete();
            $table->timestamp('created_at');
            $table->timestamp('leido_en')->nullable();
            $table->index(['user_id', 'leido_en']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('avisos_de_pago');
    }
};
