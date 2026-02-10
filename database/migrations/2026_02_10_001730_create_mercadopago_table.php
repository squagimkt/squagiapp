<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mercadopago', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained('invoices')->onDelete('cascade');
            $table->foreignId('company_id')->constrained('companies')->onDelete('cascade');
            $table->string('preference_id')->nullable()->unique()->index();
            $table->string('payment_id')->nullable()->index();
            $table->string('payment_link')->nullable();
            $table->string('status')->nullable()->index();
            $table->json('payload')->nullable();
            $table->timestamp('link_expires_at')->nullable();
            $table->timestamps();

            // Índices compostos para busca rápida
            $table->unique(['invoice_id', 'preference_id']);
            $table->index(['company_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mercadopago');
    }
};
