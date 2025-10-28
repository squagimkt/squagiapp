<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->enum('type', ['fixa', 'variável'])->default('variável');
            $table->text('comment')->nullable();
            $table->enum('status', ['pendente', 'pago', 'cancelado', 'reembolso'])->default('pendente');
            $table->timestamps();
            $table->date('payment_limit_date')->nullable();
            $table->foreignId('category_id')->constrained('expense_categories');
            $table->decimal('value', 10, 2)->default(0);
            $table->boolean('infinite_recurrence')->default(false);
            $table->string('recurrence_period', 50)->nullable();
            $table->boolean('billable')->default(false);
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('cascade');
            $table->foreignId('company_id')->nullable()->constrained('companies')->onDelete('cascade');
            $table->string('code', 255)->nullable()->comment('Código de barras ou PIX');
            $table->string('file', 255)->nullable()->comment('Boleto ou nota fiscal');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
    }
};
