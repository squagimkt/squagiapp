<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('login_attempts', function (Blueprint $table) {
            $table->timestamp('locked_until')->nullable()->after('reason');
            $table->string('lockout_type')->default('soft')->after('locked_until'); // soft = 15min, hard = 24h
            $table->index('locked_until'); // Para queries rápidas
        });
    }

    public function down(): void
    {
        Schema::table('login_attempts', function (Blueprint $table) {
            if (Schema::hasIndex('login_attempts', 'login_attempts_locked_until_index')) {
                $table->dropIndex('login_attempts_locked_until_index');
            }
            if (Schema::hasColumn('login_attempts', 'locked_until')) {
                $table->dropColumn('locked_until');
            }
            if (Schema::hasColumn('login_attempts', 'lockout_type')) {
                $table->dropColumn('lockout_type');
            }
        });
    }
};
