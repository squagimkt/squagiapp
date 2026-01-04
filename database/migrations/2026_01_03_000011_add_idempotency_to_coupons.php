<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('coupons', function (Blueprint $table) {
            $table->string('idempotency_key')->nullable()->unique()->after('end_date');
            $table->timestamp('idempotency_lock_at')->nullable()->after('idempotency_key');
            $table->index('idempotency_key');
        });
    }

    public function down(): void
    {
        Schema::table('coupons', function (Blueprint $table) {
            $table->dropIndex(['idempotency_key']);
            $table->dropUnique(['idempotency_key']);
            $table->dropColumn(['idempotency_key', 'idempotency_lock_at']);
        });
    }
};
