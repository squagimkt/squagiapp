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
        Schema::create('company_keys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')
                ->constrained('companies')
                ->cascadeOnDelete();

            // Identificação
            $table->string('name', 255);
            $table->enum('type', ['simple', 'ftps', 'ssh', 'smtp', 'api', 'database', 'custom']);
            $table->text('description')->nullable();

            // Campos reutilizáveis (genéricos)
            $table->string('host', 255)->nullable();        // URL ou host do servidor
            $table->unsignedInteger('port')->nullable();    // Porta (FTP, SSH, SMTP, DB)
            $table->string('login', 255)->nullable();       // Email/username/login
            $table->string('password', 255)->nullable();    // Senha principal (ENCRYPTED)

            // Dados específicos por tipo (ENCRYPTED)
            $table->json('credentials')->nullable();

            // Auditoria e Status
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_used_at')->nullable();
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Idempotência
            $table->string('idempotency_key', 255)->unique()->nullable();
            $table->timestamp('idempotency_lock_at')->nullable();

            $table->timestamps();

            // Índices
            $table->index('company_id');
            $table->index('type');
            $table->index('is_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('company_keys');
    }
};
