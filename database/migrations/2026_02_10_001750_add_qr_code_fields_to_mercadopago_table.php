<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mercadopago', function (Blueprint $table) {
            // Add QR Code related fields if they don't exist
            if (!Schema::hasColumn('mercadopago', 'qr_code')) {
                $table->longText('qr_code')->nullable()->after('payment_link')->comment('Base64 encoded QR Code image');
            }
            if (!Schema::hasColumn('mercadopago', 'qr_code_url')) {
                $table->string('qr_code_url')->nullable()->after('qr_code')->comment('URL of QR Code image');
            }
            if (!Schema::hasColumn('mercadopago', 'order_id')) {
                $table->string('order_id')->nullable()->unique()->index()->after('qr_code_url')->comment('Mercado Pago Order ID');
            }
        });
    }

    public function down(): void
    {
        Schema::table('mercadopago', function (Blueprint $table) {
            if (Schema::hasColumn('mercadopago', 'qr_code')) {
                $table->dropColumn('qr_code');
            }
            if (Schema::hasColumn('mercadopago', 'qr_code_url')) {
                $table->dropColumn('qr_code_url');
            }
            if (Schema::hasColumn('mercadopago', 'order_id')) {
                $table->dropColumn('order_id');
            }
        });
    }
};
