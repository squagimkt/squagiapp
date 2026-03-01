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
        Schema::table('colab_payments', function (Blueprint $table) {
            // Remove task_id foreign key and column
            $table->dropForeign(['task_id']);
            $table->dropColumn('task_id');

            // Add service_id foreign key after user_id
            $table->foreignId('service_id')->nullable()->after('user_id')->constrained('services')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('colab_payments', function (Blueprint $table) {
            // Remove service_id
            $table->dropForeign(['service_id']);
            $table->dropColumn('service_id');

            // Add task_id back
            $table->foreignId('task_id')->nullable()->after('user_id')->constrained('tasks')->onDelete('set null');
        });
    }
};
