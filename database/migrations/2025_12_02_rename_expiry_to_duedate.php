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
        if (Schema::hasColumn('estimates', 'expiry_date') && !Schema::hasColumn('estimates', 'duedate')) {
            Schema::table('estimates', function (Blueprint $table) {
                $table->renameColumn('expiry_date', 'duedate');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('estimates', 'duedate') && !Schema::hasColumn('estimates', 'expiry_date')) {
            Schema::table('estimates', function (Blueprint $table) {
                $table->renameColumn('duedate', 'expiry_date');
            });
        }
    }
};
