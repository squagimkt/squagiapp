<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Update all 'draft' status to 'pending' for estimates
        DB::table('estimates')
            ->where('status', 'draft')
            ->update(['status' => 'pending']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Reverse: update 'pending' back to 'draft' if needed
        DB::table('estimates')
            ->where('status', 'pending')
            ->update(['status' => 'draft']);
    }
};
