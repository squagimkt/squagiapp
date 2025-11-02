<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('group_invoice', function (Blueprint $table) {
            if (!Schema::hasColumn('group_invoice', 'description')) {
                $table->text('description')->nullable()->after('name');
            }
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('group_invoice', function (Blueprint $table) {
            if (Schema::hasColumn('group_invoice', 'description')) {
                $table->dropColumn('description');
            }
        });
    }
};
