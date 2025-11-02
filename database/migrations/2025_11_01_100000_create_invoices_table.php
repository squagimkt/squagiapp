<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('type')->default('Avulso');
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('user_company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->string('hash', 64)->unique();
            $table->date('date')->nullable();
            $table->date('duedate')->nullable();
            $table->date('date_payment')->nullable();
            // coupon_id is nullable; do not add FK constraint here to avoid ordering issues with migrations
            $table->unsignedBigInteger('coupon_id')->nullable();
            $table->unsignedBigInteger('taxa_id')->nullable();
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('total_tax', 15, 2)->default(0);
            $table->decimal('coupon_discount', 15, 2)->default(0);
            $table->decimal('total', 15, 2)->default(0);
            $table->decimal('value', 15, 2)->default(0);
            $table->string('status')->default('Pendente');
            $table->foreignId('addedfrom')->nullable()->constrained('users')->nullOnDelete();
            $table->json('allowed_payment_modes')->nullable();
            $table->text('clientnote')->nullable();
            $table->text('adminnote')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'user_company_id']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
