<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            // Remove whatsapp column if it exists
            if (Schema::hasColumn('leads', 'whatsapp')) {
                $table->dropColumn('whatsapp');
            }
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            // Restore whatsapp column on rollback
            if (!Schema::hasColumn('leads', 'whatsapp')) {
                $table->string('whatsapp')->nullable()->after('email');
            }
        });
    }
};
