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
        // Drop webhook logs and events first (dependências)
        Schema::dropIfExists('webhook_logs');
        Schema::dropIfExists('webhook_events');

        // Drop e recriar webhooks table com nova estrutura
        if (Schema::hasTable('webhooks')) {
            Schema::dropIfExists('webhooks');
        }

        // Create webhooks table with professional structure
        Schema::create('webhooks', function (Blueprint $table) {
            $table->id();
            $table->ulid()->unique()->index(); // For public webhook identification
            $table->string('name')->comment('Nome descritivo do webhook');
            $table->text('description')->nullable()->comment('Descrição do webhook');
            $table->string('url')->comment('URL de destino');
            $table->string('secret')->unique()->comment('Secret para validação de assinatura');
            $table->string('status')->default('active');
            
            // Event configuration
            $table->json('events')->comment('Array de eventos subscritos');
            
            // Retry configuration
            $table->integer('max_retries')->default(3)->comment('Número máximo de tentativas');
            $table->integer('retry_delay')->default(300)->comment('Delay em segundos entre tentativas');
            
            // Tracking
            $table->timestamp('last_triggered_at')->nullable();
            $table->timestamp('last_failed_at')->nullable();
            $table->integer('consecutive_failures')->default(0);
            $table->integer('total_delivered')->default(0)->comment('Total de eventos entregues com sucesso');
            $table->integer('total_failed')->default(0)->comment('Total de eventos falhados');
            
            // Headers customizados
            $table->json('headers')->nullable()->comment('Headers adicionais customizados');
            
            // Metadata
            $table->json('metadata')->nullable()->comment('Dados adicionais customizados');
            
            $table->timestamps();
            $table->softDeletes();
            
            $table->index('status');
            $table->index('created_at');
        });

        // Create webhook logs for tracking delivery
        Schema::create('webhook_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('webhook_id')->constrained('webhooks')->onDelete('cascade');
            $table->string('event')->index();
            $table->string('event_type')->comment('Type: invoice.created, estimate.updated, payment.received, etc');
            $table->longText('payload')->comment('JSON payload enviado');
            $table->string('status')->default('pending')->index();
            $table->integer('attempt')->default(1);
            $table->integer('http_code')->nullable();
            $table->longText('response')->nullable()->comment('Response do webhook endpoint');
            $table->longText('error')->nullable()->comment('Mensagem de erro se houver');
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('next_retry_at')->nullable();
            
            // Relacionamento com entidade que gerou o evento
            $table->string('entity_type')->nullable()->comment('Tipo de entidade: Invoice, Estimate, Payment');
            $table->unsignedBigInteger('entity_id')->nullable()->comment('ID da entidade');
            $table->index(['entity_type', 'entity_id']);
            
            $table->timestamps();
        });

        // Create webhook events table for configuration
        Schema::create('webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique()->comment('invoice.created, estimate.updated, etc');
            $table->string('name')->comment('Nome amigável do evento');
            $table->text('description')->nullable();
            $table->string('entity_type')->comment('Tipo de entidade: Invoice, Estimate, Payment');
            $table->enum('action', ['created', 'updated', 'deleted', 'status_changed', 'payment_received', 'rejected', 'failed', 'refunded'])->comment('Tipo de ação');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['entity_type', 'action']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('webhook_events');
        Schema::dropIfExists('webhook_logs');
        Schema::dropIfExists('webhooks');
    }
};
