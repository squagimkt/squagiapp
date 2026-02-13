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
        // Verificar se a tabela existe primeiro (para ser seguro em produção)
        if (Schema::hasTable('payment_methods_config')) {
            Schema::table('payment_methods_config', function (Blueprint $table) {
                // Adicionar campos de teste se não existirem
                if (!Schema::hasColumn('payment_methods_config', 'test_api_key')) {
                    $table->longText('test_api_key')->nullable()->after('secret_key');
                }
                if (!Schema::hasColumn('payment_methods_config', 'test_secret_key')) {
                    $table->longText('test_secret_key')->nullable()->after('test_api_key');
                }
                if (!Schema::hasColumn('payment_methods_config', 'current_environment')) {
                    $table->string('current_environment')->default('sandbox')->nullable()->after('environment');
                }
                // Adicionar índices se a tabela já existe
                if (!Schema::hasIndex('payment_methods_config', 'payment_methods_config_is_active_index')) {
                    $table->index('is_active');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('payment_methods_config')) {
            Schema::table('payment_methods_config', function (Blueprint $table) {
                if (Schema::hasColumn('payment_methods_config', 'test_api_key')) {
                    $table->dropColumn('test_api_key');
                }
                if (Schema::hasColumn('payment_methods_config', 'test_secret_key')) {
                    $table->dropColumn('test_secret_key');
                }
                if (Schema::hasColumn('payment_methods_config', 'current_environment')) {
                    $table->dropColumn('current_environment');
                }
            });
        }
    }
};
