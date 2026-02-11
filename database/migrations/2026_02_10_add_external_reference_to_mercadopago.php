<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mercadopago', function (Blueprint $table) {
            // External reference to link PIX order with invoice hash
            if (!Schema::hasColumn('mercadopago', 'external_reference')) {
                $table->string('external_reference')->nullable()->index()->after('payment_id');
            }
            
            // Store QR Code (Copia e Cola PIX)
            if (!Schema::hasColumn('mercadopago', 'qr_code')) {
                $table->text('qr_code')->nullable()->after('external_reference');
            }

            // Store QR Code image as base64
            if (!Schema::hasColumn('mercadopago', 'qr_code_url')) {
                $table->longText('qr_code_url')->nullable()->after('qr_code');
            }
        });
    }

    public function down(): void
    {
        Schema::table('mercadopago', function (Blueprint $table) {
            $table->dropIndex(['external_reference']);
            $table->dropColumn(['external_reference', 'qr_code', 'qr_code_url']);
        });
    }
};
