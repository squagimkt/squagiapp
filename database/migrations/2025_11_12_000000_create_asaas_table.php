<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asaas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained('invoices')->onDelete('cascade');
            $table->foreignId('company_id')->constrained('companies')->onDelete('cascade');
            $table->string('asaas_payment_id')->nullable()->unique()->index();
            $table->string('asaas_customer_id')->nullable();
            $table->string('asaas_invoice_url')->nullable();
            $table->string('status')->nullable()->index();
            $table->json('payload')->nullable();
            $table->timestamp('link_expires_at')->nullable();
            $table->timestamps();

            // Índices compostos para busca rápida
            $table->unique(['invoice_id', 'asaas_payment_id']);
            $table->index(['company_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asaas');
    }
};
