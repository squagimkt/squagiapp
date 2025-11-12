<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // First, migrate existing Asaas data from invoices to asaas table
        // Only migrate records that have asaas_payment_id (not null)
        DB::statement('
            INSERT INTO asaas (invoice_id, company_id, asaas_payment_id, asaas_customer_id, asaas_invoice_url, status, payload, link_expires_at, created_at, updated_at)
            SELECT 
                id,
                company_id,
                asaas_payment_id,
                NULL,
                asaas_invoice_url,
                asaas_status,
                asaas_payload,
                asaas_link_expires_at,
                NOW(),
                NOW()
            FROM invoices
            WHERE asaas_payment_id IS NOT NULL
        ');

        // Then drop the columns from invoices
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn([
                'asaas_payment_id',
                'asaas_invoice_url',
                'asaas_status',
                'asaas_payload',
                'asaas_link_expires_at',
            ]);
        });
    }

    public function down(): void
    {
        // Restore columns to invoices
        Schema::table('invoices', function (Blueprint $table) {
            $table->string('asaas_payment_id')->nullable()->index();
            $table->string('asaas_invoice_url')->nullable();
            $table->string('asaas_status')->nullable()->index();
            $table->json('asaas_payload')->nullable();
            $table->timestamp('asaas_link_expires_at')->nullable();
        });

        // Delete migrated data
        DB::statement('DELETE FROM asaas WHERE asaas_payment_id IS NOT NULL');
    }
};
