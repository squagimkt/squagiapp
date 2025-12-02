<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('estimates', function (Blueprint $table) {
            // Desconto
            $table->string('discount_type')->default('none')->after('total'); // none, percent, fixed
            $table->decimal('discount_value', 15, 2)->default(0)->after('discount_type');
            $table->foreignId('coupon_id')->nullable()->after('discount_value')->constrained('coupons')->cascadeOnDelete();
            
            // Agente/Vendedor
            $table->foreignId('collaborator_id')->nullable()->after('coupon_id')->constrained('users')->cascadeOnDelete();
            
            // Recorrência
            $table->boolean('is_recurring')->default(false)->after('collaborator_id');
            $table->string('recurrence_period')->default('none')->after('is_recurring'); // none, daily, weekly, monthly, yearly
            $table->boolean('infinite_recurrence')->default(false)->after('recurrence_period');
            $table->integer('total_cycles')->default(1)->after('infinite_recurrence');
            
            // Admin criador
            $table->foreignId('user_id')->nullable()->after('total_cycles')->constrained('users')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('estimates', function (Blueprint $table) {
            $table->dropForeignIdFor('coupons');
            $table->dropForeignIdFor('users'); // collaborator
            $table->dropColumn(['discount_type', 'discount_value', 'coupon_id', 'collaborator_id', 'is_recurring', 'recurrence_period', 'infinite_recurrence', 'total_cycles', 'user_id']);
        });
    }
};
