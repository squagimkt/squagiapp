<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('asaas', function (Blueprint $table) {
            // Add lead_id column if it doesn't exist
            if (!Schema::hasColumn('asaas', 'lead_id')) {
                $table->foreignId('lead_id')->nullable()->constrained('leads')->onDelete('set null')->after('company_id');
            }
            
            // Add asaas_qrcode_id if it doesn't exist
            if (!Schema::hasColumn('asaas', 'asaas_qrcode_id')) {
                $table->string('asaas_qrcode_id')->nullable()->index()->after('asaas_payment_id');
            }
            
            // Add external_reference if it doesn't exist
            if (!Schema::hasColumn('asaas', 'external_reference')) {
                $table->string('external_reference')->nullable()->index()->after('asaas_qrcode_id');
            }
            
            // Add qrcode_payload if it doesn't exist
            if (!Schema::hasColumn('asaas', 'qrcode_payload')) {
                $table->text('qrcode_payload')->nullable()->after('payload');
            }
            
            // Add qrcode_image if it doesn't exist
            if (!Schema::hasColumn('asaas', 'qrcode_image')) {
                $table->longText('qrcode_image')->nullable()->after('qrcode_payload');
            }
        });
    }

    public function down(): void
    {
        Schema::table('asaas', function (Blueprint $table) {
            if (Schema::hasColumn('asaas', 'lead_id')) {
                $table->dropForeign(['lead_id']);
                $table->dropColumn('lead_id');
            }
            
            if (Schema::hasColumn('asaas', 'asaas_qrcode_id')) {
                $table->dropIndex(['asaas_qrcode_id']);
                $table->dropColumn('asaas_qrcode_id');
            }
            
            if (Schema::hasColumn('asaas', 'external_reference')) {
                $table->dropIndex(['external_reference']);
                $table->dropColumn('external_reference');
            }
            
            if (Schema::hasColumn('asaas', 'qrcode_payload')) {
                $table->dropColumn('qrcode_payload');
            }
            
            if (Schema::hasColumn('asaas', 'qrcode_image')) {
                $table->dropColumn('qrcode_image');
            }
        });
    }
};
