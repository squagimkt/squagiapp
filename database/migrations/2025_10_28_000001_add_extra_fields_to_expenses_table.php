<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->boolean('due_date_reminder')->default(false)->after('file');
            $table->unsignedInteger('reminder_days')->nullable()->after('due_date_reminder');
            $table->foreignId('parent_expense_id')->nullable()->constrained('expenses')->nullOnDelete()->after('reminder_days');
            $table->boolean('is_parcel')->default(false)->after('parent_expense_id');
            $table->string('parcel_number', 20)->nullable()->after('is_parcel');
            $table->unsignedInteger('total_parcels')->nullable()->after('parcel_number');
        });
    }

    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('parent_expense_id');
            $table->dropColumn(['due_date_reminder', 'reminder_days', 'is_parcel', 'parcel_number', 'total_parcels']);
        });
    }
};
