<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->string('asaas_payment_id')->nullable()->index();
            $table->string('asaas_invoice_url')->nullable();
            $table->string('asaas_status')->nullable()->index();
            $table->json('asaas_payload')->nullable();
            $table->timestamp('asaas_link_expires_at')->nullable();
        });
    }

    public function down(): void
    {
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
};
