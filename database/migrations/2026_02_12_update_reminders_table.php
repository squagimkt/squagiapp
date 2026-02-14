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
        Schema::table('reminders', function (Blueprint $table) {
            // Add new combined datetime column as nullable first
            if (!Schema::hasColumn('reminders', 'reminder_datetime')) {
                $table->dateTime('reminder_datetime')->nullable()->after('description');
            }
        });

        // Migrate existing data - combine reminder_date and reminder_time
        if (Schema::hasColumn('reminders', 'reminder_date')) {
            \DB::statement('UPDATE reminders SET reminder_datetime = CONCAT(reminder_date, " ", COALESCE(reminder_time, "00:00:00")) WHERE reminder_datetime IS NULL AND reminder_date IS NOT NULL');
        }

        Schema::table('reminders', function (Blueprint $table) {
            // Drop old columns if they exist
            if (Schema::hasColumn('reminders', 'reminder_date')) {
                $table->dropColumn(['reminder_date', 'reminder_time']);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('reminders', function (Blueprint $table) {
            $table->date('reminder_date');
            $table->time('reminder_time')->nullable();
        });

        // Migrate data back
        \DB::statement('UPDATE reminders SET reminder_date = DATE(reminder_datetime), reminder_time = TIME(reminder_datetime)');

        Schema::table('reminders', function (Blueprint $table) {
            $table->dropColumn(['reminder_datetime']);
        });
    }
};

