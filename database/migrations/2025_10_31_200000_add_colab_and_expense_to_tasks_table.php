<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            if (!Schema::hasColumn('tasks', 'colab_id')) {
                $table->foreignId('colab_id')->nullable()->after('user_id')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('tasks', 'expense_id')) {
                $table->foreignId('expense_id')->nullable()->after('colab_id')->constrained('expenses')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            if (Schema::hasColumn('tasks', 'expense_id')) {
                $table->dropForeign(['expense_id']);
                $table->dropColumn('expense_id');
            }
            if (Schema::hasColumn('tasks', 'colab_id')) {
                $table->dropForeign(['colab_id']);
                $table->dropColumn('colab_id');
            }
        });
    }
};
