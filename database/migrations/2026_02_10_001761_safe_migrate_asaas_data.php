<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations - Safe version that doesn't break on re-runs
     */
    public function up(): void
    {
        // Verificar se as colunas ainda existem em invoices
        if (Schema::hasTable('invoices') && Schema::hasColumn('invoices', 'asaas_payment_id')) {
            // Migrar dados existentes se ainda não foram migrados
            $count = DB::table('invoices')
                ->whereNotNull('asaas_payment_id')
                ->count();

            if ($count > 0) {
                // Usar INSERT IGNORE para evitar duplicatas
                DB::statement('
                    INSERT IGNORE INTO asaas (invoice_id, company_id, asaas_payment_id, asaas_customer_id, asaas_invoice_url, status, payload, link_expires_at, created_at, updated_at)
                    SELECT 
                        id,
                        company_id,
                        asaas_payment_id,
                        NULL,
                        asaas_invoice_url,
                        asaas_status,
                        asaas_payload,
                        asaas_link_expires_at,
                        COALESCE(created_at, NOW()),
                        COALESCE(updated_at, NOW())
                    FROM invoices
                    WHERE asaas_payment_id IS NOT NULL
                        AND id NOT IN (SELECT invoice_id FROM asaas WHERE invoice_id IS NOT NULL)
                ');
            }

            // Remover colunas do invoices se ainda existirem
            Schema::table('invoices', function (Blueprint $table) {
                if (Schema::hasColumn('invoices', 'asaas_payment_id')) {
                    $table->dropColumn('asaas_payment_id');
                }
                if (Schema::hasColumn('invoices', 'asaas_invoice_url')) {
                    $table->dropColumn('asaas_invoice_url');
                }
                if (Schema::hasColumn('invoices', 'asaas_status')) {
                    $table->dropColumn('asaas_status');
                }
                if (Schema::hasColumn('invoices', 'asaas_payload')) {
                    $table->dropColumn('asaas_payload');
                }
                if (Schema::hasColumn('invoices', 'asaas_link_expires_at')) {
                    $table->dropColumn('asaas_link_expires_at');
                }
            });
        }
    }

    public function down(): void
    {
        // Adicionar colunas de volta ao invoices se necessário
        if (Schema::hasTable('invoices') && !Schema::hasColumn('invoices', 'asaas_payment_id')) {
            Schema::table('invoices', function (Blueprint $table) {
                $table->string('asaas_payment_id')->nullable()->index();
                $table->string('asaas_invoice_url')->nullable();
                $table->string('asaas_status')->nullable()->index();
                $table->json('asaas_payload')->nullable();
                $table->timestamp('asaas_link_expires_at')->nullable();
            });
        }
    }
};
