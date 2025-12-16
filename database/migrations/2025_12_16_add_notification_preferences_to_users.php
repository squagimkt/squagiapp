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
            $table->boolean('notify_push')->default(false);
            $table->boolean('notify_sms')->default(false);
            $table->boolean('notify_whatsapp')->default(true);
            $table->boolean('notify_email')->default(false);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'notify_push',
                'notify_sms',
                'notify_whatsapp',
                'notify_email',
            ]);
        });
    }
};
