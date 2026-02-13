<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('notes') && !Schema::hasColumn('notes', 'description')) {
            Schema::table('notes', function (Blueprint $table) {
                // Renomear 'content' para 'description' se ainda existir 'content'
                if (Schema::hasColumn('notes', 'content')) {
                    DB::statement('ALTER TABLE notes CHANGE COLUMN content description LONGTEXT');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('notes') && Schema::hasColumn('notes', 'description')) {
            Schema::table('notes', function (Blueprint $table) {
                DB::statement('ALTER TABLE notes CHANGE COLUMN description content LONGTEXT');
            });
        }
    }
};
?>
