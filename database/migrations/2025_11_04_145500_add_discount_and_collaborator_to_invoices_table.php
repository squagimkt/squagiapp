<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            if (!Schema::hasColumn('invoices', 'discount')) {
                $table->decimal('discount', 15, 2)->default(0)->after('coupon_id');
            }

            if (!Schema::hasColumn('invoices', 'discount_type')) {
                $table->string('discount_type')->default('none')->after('discount');
            }

            if (!Schema::hasColumn('invoices', 'collaborator_id')) {
                $table->foreignId('collaborator_id')->nullable()->after('addedfrom')->constrained('users')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            if (Schema::hasColumn('invoices', 'collaborator_id')) {
                $table->dropForeign(['collaborator_id']);
                $table->dropColumn('collaborator_id');
            }

            if (Schema::hasColumn('invoices', 'discount_type')) {
                $table->dropColumn('discount_type');
            }

            if (Schema::hasColumn('invoices', 'discount')) {
                $table->dropColumn('discount');
            }
        });
    }
};
