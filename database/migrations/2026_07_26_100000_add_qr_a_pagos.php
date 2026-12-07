<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * El QR presencial de un cobro. Un mismo intento de cobro puede tener dos
 * puertas abiertas a la vez: el QR (se paga desde la app de Mercado Pago) y el
 * link del checkout (se paga con tarjeta en el navegador).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pagos', function (Blueprint $table) {
            $table->text('qr_data')->nullable()->after('init_point');
            $table->string('in_store_order_id')->nullable()->after('qr_data');
        });
    }

    public function down(): void
    {
        Schema::table('pagos', function (Blueprint $table) {
            $table->dropColumn(['qr_data', 'in_store_order_id']);
        });
    }
};
