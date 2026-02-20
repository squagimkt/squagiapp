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
        Schema::create('company_sites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->onDelete('cascade');
            $table->string('hospedagem')->nullable();
            $table->boolean('hospedagem_status')->default(false);
            $table->string('dominio')->nullable();
            $table->enum('dominio_status', ['Registrado', 'Disponível', 'Congelado'])->nullable();
            $table->boolean('desenvolvido_pela_squagi')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('company_sites');
    }
};
