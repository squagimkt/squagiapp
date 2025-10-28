<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Consolidated into original create_expense_categories_table migration.
        // Keep this migration as a no-op to avoid issues in environments that have it on disk.
        Schema::table('expense_categories', function (Blueprint $table) {
            // Add columns only if they don't already exist (idempotent safety)
            if (!Schema::hasColumn('expense_categories', 'category_id')) {
                $table->foreignId('category_id')
                    ->nullable()
                    ->after('name')
                    ->constrained('expense_categories')
                    ->nullOnDelete();
                $table->index('category_id');
            }
            if (!Schema::hasColumn('expense_categories', 'description')) {
                $table->text('description')->nullable()->after('category_id');
            }
        });
    }

    public function down(): void
    {
        // Since columns now live in the base migration, do not attempt to drop them here.
        // This keeps rollback behavior consistent whether this file exists or not.
    }
};
