<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Fix: Change qr_code_url field from string to longText
     * The base64 encoded QR code image is too large for a string field
     */
    public function up(): void
    {
        Schema::table('mercadopago', function (Blueprint $table) {
            // Change qr_code_url from string to longText to store full base64 image
            if (Schema::hasColumn('mercadopago', 'qr_code_url')) {
                $table->longText('qr_code_url')->nullable()->change();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('mercadopago', function (Blueprint $table) {
            if (Schema::hasColumn('mercadopago', 'qr_code_url')) {
                $table->string('qr_code_url')->nullable()->change();
            }
        });
    }
};
