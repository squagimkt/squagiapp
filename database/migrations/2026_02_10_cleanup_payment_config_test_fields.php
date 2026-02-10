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
        Schema::table('payment_methods_config', function (Blueprint $table) {
            // Drop test fields - no longer needed, only production is used
            if (Schema::hasColumn('payment_methods_config', 'test_api_key')) {
                $table->dropColumn('test_api_key');
            }
            if (Schema::hasColumn('payment_methods_config', 'test_secret_key')) {
                $table->dropColumn('test_secret_key');
            }
            // Remove environment tracking columns - only production is used now
            if (Schema::hasColumn('payment_methods_config', 'environment')) {
                $table->dropColumn('environment');
            }
            if (Schema::hasColumn('payment_methods_config', 'current_environment')) {
                $table->dropColumn('current_environment');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payment_methods_config', function (Blueprint $table) {
            // Restore if rollback is needed
            $table->longText('test_api_key')->nullable()->after('secret_key');
            $table->longText('test_secret_key')->nullable()->after('test_api_key');
            $table->string('environment')->default('production')->after('test_secret_key');
            $table->string('current_environment')->default('production')->nullable()->after('environment');
        });
    }
};
