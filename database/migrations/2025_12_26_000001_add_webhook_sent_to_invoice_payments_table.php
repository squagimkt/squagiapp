<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoice_payments', function (Blueprint $table) {
            $table->boolean('webhook_sent')->default(false)->after('note');
            $table->dateTime('webhook_sent_at')->nullable()->after('webhook_sent');
            $table->index('webhook_sent');
        });
    }

    public function down(): void
    {
        Schema::table('invoice_payments', function (Blueprint $table) {
            $table->dropIndex(['webhook_sent']);
            $table->dropColumn(['webhook_sent', 'webhook_sent_at']);
        });
    }
};
