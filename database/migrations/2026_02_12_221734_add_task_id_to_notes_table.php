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
        Schema::table('notes', function (Blueprint $table) {
            if (!Schema::hasColumn('notes', 'task_id')) {
                $table->unsignedBigInteger('task_id')->nullable()->after('company_id');
                $table->foreign('task_id')->references('id')->on('tasks')->onDelete('set null');
                $table->index('task_id');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('notes', function (Blueprint $table) {
            if (Schema::hasColumn('notes', 'task_id')) {
                try {
                    $table->dropForeign(['task_id']);
                } catch (\Exception $e) {}
                try {
                    $table->dropIndex(['task_id']);
                } catch (\Exception $e) {}
                $table->dropColumn('task_id');
            }
        });
    }
};
