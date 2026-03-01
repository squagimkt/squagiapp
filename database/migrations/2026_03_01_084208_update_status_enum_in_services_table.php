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
        // Update enum to include all statuses needed for arts and logos
        \DB::statement("ALTER TABLE services MODIFY COLUMN status ENUM('pending', 'waiting_payment', 'accepted', 'in_progress', 'awaiting_review', 'rejected', 'completed', 'canceled')");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revert to original enum values
        \DB::statement("ALTER TABLE services MODIFY COLUMN status ENUM('pending', 'accepted', 'in_progress', 'completed')");
    }
};
