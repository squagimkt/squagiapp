<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            // Remover task_id se existir (com FK)
            if (Schema::hasColumn('expenses', 'task_id')) {
                $table->dropForeign(['task_id']);
                $table->dropColumn('task_id');
            }
        });

        // Adicionar service_id com FK para services
        Schema::table('expenses', function (Blueprint $table) {
            if (!Schema::hasColumn('expenses', 'service_id')) {
                $table->foreignId('service_id')->nullable()->after('company_id')->constrained('services')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            // Remover service_id
            if (Schema::hasColumn('expenses', 'service_id')) {
                $table->dropForeign(['service_id']);
                $table->dropColumn('service_id');
            }
        });

        // Adicionar de volta task_id se necessário (comentado por enquanto)
        // Schema::table('expenses', function (Blueprint $table) {
        //     if (!Schema::hasColumn('expenses', 'task_id')) {
        //         $table->foreignId('task_id')->nullable()->after('company_id')->constrained('tasks')->nullOnDelete();
        //     }
        // });
    }
};
