<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('activity_logs', function (Blueprint $table) {
            // Add new columns
            if (!Schema::hasColumn('activity_logs', 'related_model_type')) {
                $table->string('related_model_type', 255)->nullable()->after('category');
            }
            if (!Schema::hasColumn('activity_logs', 'related_model_id')) {
                $table->unsignedBigInteger('related_model_id')->nullable()->after('related_model_type');
            }
        });
    }

    public function down(): void
    {
        Schema::table('activity_logs', function (Blueprint $table) {
            $table->dropColumn(['related_model_type', 'related_model_id']);
        });
    }
};
