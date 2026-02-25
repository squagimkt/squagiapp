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
        Schema::table('service_logos', function (Blueprint $table) {
            $table->timestamp('designer_completed_at')->nullable()->comment('When designer completed the logo work');
            $table->string('hours_worked')->nullable()->comment('Total hours worked format (HH:MM or DDD:HH)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('service_logos', function (Blueprint $table) {
            $table->dropColumn(['designer_completed_at', 'hours_worked']);
        });
    }
};
