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
        Schema::table('company_logotipos', function (Blueprint $table) {
            $table->renameColumn('colorida', 'colored');
            $table->renameColumn('branca', 'white');
            $table->renameColumn('preto_branco', 'black_white');
            $table->renameColumn('identidade_logo', 'brand_identity');
            $table->renameColumn('vetorizada', 'vectorized');
            $table->renameColumn('arquivo_logo', 'logo_file');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('company_logotipos', function (Blueprint $table) {
            $table->renameColumn('colored', 'colorida');
            $table->renameColumn('white', 'branca');
            $table->renameColumn('black_white', 'preto_branco');
            $table->renameColumn('brand_identity', 'identidade_logo');
            $table->renameColumn('vectorized', 'vetorizada');
            $table->renameColumn('logo_file', 'arquivo_logo');
        });
    }
};
