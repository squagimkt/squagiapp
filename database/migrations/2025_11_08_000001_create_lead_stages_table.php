<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('lead_stages', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedInteger('position')->default(0); // ordering for kanban
            $table->timestamps();
        });

        // Seed default stages
        DB::table('lead_stages')->insert([
            ['name' => 'Lead', 'position' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Vendido', 'position' => 2, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('lead_stages');
    }
};