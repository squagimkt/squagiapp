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
        Schema::table('service_arts', function (Blueprint $table) {
            $table->boolean('for_graphic_printing')->default(false)->after('type');
            $table->integer('art_quantity')->nullable()->after('for_graphic_printing');
            $table->string('printing_type')->nullable()->after('art_quantity');
            $table->string('template_file')->nullable()->after('printing_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('service_arts', function (Blueprint $table) {
            $table->dropColumn(['for_graphic_printing', 'art_quantity', 'printing_type', 'template_file']);
        });
    }
};
