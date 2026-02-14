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
        Schema::table('leads', function (Blueprint $table) {
            // Add converted boolean column if it doesn't exist
            if (!Schema::hasColumn('leads', 'converted')) {
                $table->boolean('converted')->default(false)->after('company_id');
            }

            // Drop redundant columns if they exist (indices will be automatically dropped)
            if (Schema::hasColumn('leads', 'accepted_at')) {
                $table->dropColumn('accepted_at');
            }

            if (Schema::hasColumn('leads', 'converted_at')) {
                $table->dropColumn('converted_at');
            }

            if (Schema::hasColumn('leads', 'full_data_filled')) {
                $table->dropColumn('full_data_filled');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            // Restore removed columns first
            if (!Schema::hasColumn('leads', 'accepted_at')) {
                $table->timestamp('accepted_at')->nullable();
            }

            if (!Schema::hasColumn('leads', 'converted_at')) {
                $table->timestamp('converted_at')->nullable();
            }

            if (!Schema::hasColumn('leads', 'full_data_filled')) {
                $table->boolean('full_data_filled')->default(false);
            }

            // Drop converted column
            if (Schema::hasColumn('leads', 'converted')) {
                $table->dropColumn('converted');
            }
        });
    }
};
