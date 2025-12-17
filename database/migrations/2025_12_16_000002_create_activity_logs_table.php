<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            
            // Quem/O que fez
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('set null');
            $table->enum('user_type', ['user', 'system', 'webhook'])->default('user');
            $table->string('user_name', 255)->nullable();
            
            // Qual empresa
            $table->foreignId('company_id')->nullable()->constrained('companies')->onDelete('set null');
            
            // O que aconteceu
            $table->string('action', 255);                    // 'created', 'updated', 'deleted', 'auto_processed'
            $table->string('model_type', 255);                // 'Invoice', 'Estimate', 'Payment', etc
            $table->unsignedBigInteger('model_id');
            
            // Categoria (agrupa ações)
            $table->string('category', 255)->nullable();      // 'financial', 'lead', 'system', 'notification'
            
            // Descrição legível
            $table->text('description');
            
            // Contexto técnico
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            
            // Rastreabilidade de processo
            $table->unsignedBigInteger('related_id')->nullable();
            $table->string('related_type', 255)->nullable();
            
            $table->timestamp('created_at')->useCurrent();
            
            // Índices
            $table->index('user_id');
            $table->index('company_id');
            $table->index(['model_type', 'model_id']);
            $table->index('action');
            $table->index('user_type');
            $table->index('category');
            $table->index('created_at');
            $table->index(['company_id', 'user_type', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
