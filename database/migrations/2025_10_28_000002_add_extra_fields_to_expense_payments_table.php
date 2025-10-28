<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('expense_payments', function (Blueprint $table) {
            $table->enum('payment_method', ['pix', 'ted', 'boleto', 'cartao_credito', 'cartao_debito', 'dinheiro'])->nullable()->after('file');
            $table->foreignId('approved_by_user_id')->nullable()->constrained('users')->nullOnDelete()->after('payment_method');
            $table->timestamp('approved_at')->nullable()->after('approved_by_user_id');
        });
    }

    public function down(): void
    {
        Schema::table('expense_payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('approved_by_user_id');
            $table->dropColumn(['payment_method', 'approved_at']);
        });
    }
};
