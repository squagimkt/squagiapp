<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mercadopago', function (Blueprint $table) {
            // Change qr_code_url from string to longText to accommodate base64 encoded data
            $table->longText('qr_code_url')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('mercadopago', function (Blueprint $table) {
            // Revert back to string (will lose data if longer than 255 chars)
            $table->string('qr_code_url')->nullable()->change();
        });
    }
};
