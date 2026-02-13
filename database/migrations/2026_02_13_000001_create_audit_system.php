<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Se a tabela activity_logs já existe, apenas garantir os campos necessários
        if (!Schema::hasTable('activity_logs')) {
            Schema::create('activity_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('user_type')->default('admin');
                $table->string('user_name')->nullable();
                $table->unsignedBigInteger('company_id')->nullable();
                $table->string('action'); // created, updated, deleted
                $table->string('model_type'); // App\Models\Note, App\Models\Reminder, etc
                $table->unsignedBigInteger('model_id');
                $table->string('category')->nullable(); // note, reminder, estimate, invoice, lead, company, etc
                $table->longText('description')->nullable();
                $table->string('ip_address')->nullable();
                $table->string('user_agent')->nullable();
                $table->unsignedBigInteger('lead_id')->nullable(); // Referência ao lead (para filtrar histórico)
                $table->unsignedBigInteger('related_id')->nullable();
                $table->string('related_type')->nullable();
                $table->string('related_model_type')->nullable();
                $table->unsignedBigInteger('related_model_id')->nullable();
                $table->timestamps();
                
                $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');
                $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
                $table->foreign('lead_id')->references('id')->on('leads')->onDelete('cascade');
                
                $table->index('lead_id');
                $table->index('model_type');
                $table->index('action');
                $table->index('created_at');
            });
        }

        if (!Schema::hasTable('activity_log_changes')) {
            Schema::create('activity_log_changes', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('activity_log_id');
                $table->string('field');
                $table->longText('old_value')->nullable();
                $table->longText('new_value')->nullable();
                $table->timestamps();

                $table->foreign('activity_log_id')->references('id')->on('activity_logs')->onDelete('cascade');
                $table->index('activity_log_id');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_log_changes');
        Schema::dropIfExists('activity_logs');
    }
};
