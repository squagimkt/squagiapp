<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('items')) {
            Schema::table('items', function (Blueprint $table) {
                if (Schema::hasColumn('items', 'tax')) {
                    $table->dropColumn('tax');
                }
                if (Schema::hasColumn('items', 'tax2')) {
                    $table->dropColumn('tax2');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('items')) {
            Schema::table('items', function (Blueprint $table) {
                if (!Schema::hasColumn('items', 'tax')) {
                    $table->unsignedBigInteger('tax')->nullable();
                }
                if (!Schema::hasColumn('items', 'tax2')) {
                    $table->unsignedBigInteger('tax2')->nullable();
                }
            });
        }
    }
};
