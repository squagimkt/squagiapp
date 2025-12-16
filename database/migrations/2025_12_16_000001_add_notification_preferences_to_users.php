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
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('notify_push')->default(false)->after('pix_type');
            $table->boolean('notify_sms')->default(false)->after('notify_push');
            $table->boolean('notify_whatsapp')->default(true)->after('notify_sms');
            $table->boolean('notify_email')->default(false)->after('notify_whatsapp');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['notify_push', 'notify_sms', 'notify_whatsapp', 'notify_email']);
        });
    }
};
