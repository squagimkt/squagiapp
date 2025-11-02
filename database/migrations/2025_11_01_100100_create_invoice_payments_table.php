<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoice_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete();
            $table->foreignId('payer_company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->foreignId('payer_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('value', 15, 2);
            $table->string('paymentmode')->nullable();
            $table->string('paymentmethod')->nullable();
            $table->dateTime('date')->nullable();
            $table->dateTime('daterecorded')->nullable();
            $table->string('transactionid')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index('invoice_id');
            $table->index('transactionid');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_payments');
    }
};
