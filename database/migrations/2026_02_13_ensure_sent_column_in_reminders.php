<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('reminders') && !Schema::hasColumn('reminders', 'sent')) {
            Schema::table('reminders', function (Blueprint $table) {
                $table->boolean('sent')->default(false)->after('reminder_datetime');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('reminders') && Schema::hasColumn('reminders', 'sent')) {
            Schema::table('reminders', function (Blueprint $table) {
                $table->dropColumn('sent');
            });
        }
    }
};
?>
