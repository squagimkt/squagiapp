<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('payment_methods_config', function (Blueprint $table) {
            $table->id();
            
            // Identificar qual provider de pagamento (asaas, mercadopago, etc)
            $table->string('provider')->unique();
            
            // Dados sensíveis (será criptografado)
            $table->longText('api_key')->nullable();
            $table->longText('secret_key')->nullable();
            $table->longText('test_api_key')->nullable();
            $table->longText('test_secret_key')->nullable();
            
            // Configurações públicas
            $table->string('environment')->default('sandbox'); // production, sandbox
            $table->string('current_environment')->default('sandbox')->nullable();
            $table->boolean('is_active')->default(false);
            $table->json('webhook_config')->nullable(); // Configurações adicionais de webhook
            
            // Rastreamento
            $table->timestamps();
            
            // Índices
            $table->index('provider');
            $table->index('is_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_methods_config');
    }
};
