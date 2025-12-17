<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Drop old table if it exists
        if (Schema::hasTable('activity_log_meta')) {
            Schema::drop('activity_log_meta');
        }
    }

    public function down(): void
    {
        // No rollback needed
    }
};
