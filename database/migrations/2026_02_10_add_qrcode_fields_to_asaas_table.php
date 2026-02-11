<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('asaas', function (Blueprint $table) {
            // Track the QR Code ID (different from payment ID)
            if (!Schema::hasColumn('asaas', 'asaas_qrcode_id')) {
                $table->string('asaas_qrcode_id')->nullable()->index()->after('asaas_payment_id');
            }
            
            // External reference to link QR Code with invoice hash
            if (!Schema::hasColumn('asaas', 'external_reference')) {
                $table->string('external_reference')->nullable()->index()->after('asaas_qrcode_id');
            }
            
            // Store QR Code payload (PIX string)
            if (!Schema::hasColumn('asaas', 'qrcode_payload')) {
                $table->text('qrcode_payload')->nullable()->after('external_reference');
            }

            // Store QR Code image as base64
            if (!Schema::hasColumn('asaas', 'qrcode_image')) {
                $table->longText('qrcode_image')->nullable()->after('qrcode_payload');
            }
        });
    }

    public function down(): void
    {
        Schema::table('asaas', function (Blueprint $table) {
            $table->dropIndex(['asaas_qrcode_id']);
            $table->dropIndex(['external_reference']);
            $table->dropColumn(['asaas_qrcode_id', 'external_reference', 'qrcode_payload', 'qrcode_image']);
        });
    }
};
